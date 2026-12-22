<?php

namespace App\Http\Controllers\Admin;

use App\Events\DeliveryOfferUpdated;
use App\Events\DeliveryPartnerAssigned;
use App\Events\PaymentStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\AuditLogService;
use App\Services\Finance\PaymentLedgerService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderDispatchController extends Controller
{
    private const DISPATCHABLE_ORDER_STATUSES = ['accepted', 'preparing', 'ready_for_pickup'];

    public function __construct(private readonly AuditLogService $audit) {}

    public function assignDelivery(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'delivery_partner_id' => ['required', 'integer', 'exists:delivery_partner_profiles,id'],
            'force_unavailable' => ['sometimes', 'boolean'],
        ]);

        $forceUnavailable = (bool) ($validated['force_unavailable'] ?? false);

        $result = DB::transaction(function () use ($request, $order, $validated, $forceUnavailable) {
            $partner = DeliveryPartnerProfile::query()
                ->whereKey($validated['delivery_partner_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $partner->isApproved()) {
                return ['error' => 'The selected delivery partner is not approved.', 'status' => 422];
            }

            if ($partner->availability_status !== 'available' && ! $forceUnavailable) {
                return ['error' => 'The selected delivery partner is not currently available.', 'status' => 422];
            }

            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('branch')
                ->firstOrFail();

            if (! in_array($lockedOrder->order_status, self::DISPATCHABLE_ORDER_STATUSES, true)) {
                return [
                    'error' => "Order cannot be assigned a delivery partner while in [{$lockedOrder->order_status}] status.",
                    'status' => 422,
                ];
            }

            if (! $lockedOrder->isPaymentClearedForDispatch()) {
                return ['error' => 'Online payment must be approved before assigning this order to a rider.', 'status' => 422];
            }

            if ($lockedOrder->delivery()->exists()) {
                return ['error' => 'A delivery partner is already assigned to this order.', 'status' => 422];
            }

            $now = now();
            $competingOffers = DeliveryRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->get();

            if ($competingOffers->isNotEmpty()) {
                DeliveryRequest::query()
                    ->whereKey($competingOffers->pluck('id'))
                    ->update(['status' => 'cancelled', 'responded_at' => $now]);

                foreach ($competingOffers as $offer) {
                    $offer->status = 'cancelled';
                    DeliveryOfferUpdated::dispatch(
                        $offer,
                        'pending',
                        'cancelled',
                        $now->toIso8601String()
                    );
                }
            }

            $cashToCollect = $lockedOrder->payment_method === 'cash_on_delivery'
                ? (float) $lockedOrder->total_amount
                : 0.00;

            $delivery = Delivery::create([
                'order_id' => $lockedOrder->id,
                'tracking_token' => 'TRK-'.Str::upper(Str::random(24)),
                'delivery_partner_id' => $partner->id,
                'assigned_by' => $request->user()->id,
                'status' => 'assigned',
                'delivery_earning' => 0,
                'cash_collected' => $cashToCollect,
                'assigned_at' => $now,
            ]);

            $delivery->setRelation('deliveryPartner', $partner);

            $this->audit->record(
                $request,
                'order.delivery_assigned',
                'deliveries',
                $delivery,
                null,
                [
                    'order_id' => $lockedOrder->id,
                    'delivery_partner_id' => $partner->id,
                    'status' => $delivery->status,
                    'cash_collected' => $delivery->cash_collected,
                    'override_unavailable' => $partner->availability_status !== 'available' && $forceUnavailable,
                ]
            );

            DeliveryPartnerAssigned::dispatch($delivery, $lockedOrder->branch->restaurant_profile_id);

            return ['data' => $delivery];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json($result, 201);
    }

    public function updatePaymentStatus(
        Request $request,
        Payment $payment,
        OrderStatusService $statusService,
        \App\Services\DeliveryDispatchService $dispatchService
    ): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['paid', 'failed', 'partially_refunded', 'refunded'])],
            'transaction_reference' => ['nullable', 'string', 'max:150'],
        ]);

        $result = DB::transaction(function () use ($request, $payment, $validated, $statusService) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $lockedPayment->status;
            $requestedStatus = $validated['status'];
            $processedRefundTotal = round((float) Refund::query()
                ->where('payment_id', $lockedPayment->id)
                ->where('status', Refund::STATUS_PROCESSED)
                ->sum('amount'), 2);
            $paymentAmount = round((float) $lockedPayment->amount, 2);

            $derivedRefundStatus = $processedRefundTotal <= 0
                ? null
                : ($processedRefundTotal >= $paymentAmount - 0.001 ? 'refunded' : 'partially_refunded');

            if (in_array($requestedStatus, ['partially_refunded', 'refunded'], true)) {
                if ($derivedRefundStatus === null || $requestedStatus !== $derivedRefundStatus) {
                    return [
                        'error' => 'Refund payment statuses are derived from processed refunds and cannot be set manually.',
                        'status' => 422,
                    ];
                }
            }

            if (in_array($requestedStatus, ['paid', 'failed'], true)
                && ($derivedRefundStatus !== null || in_array($previousStatus, ['partially_refunded', 'refunded'], true))) {
                return [
                    'error' => 'A payment with refunded funds cannot be changed to paid or failed.',
                    'status' => 422,
                ];
            }

            if ($requestedStatus === 'paid' && $lockedPayment->payment_method === 'cash_on_delivery') {
                return [
                    'error' => 'Cash on delivery payments must be marked paid through delivery cash collection, not manual status updates.',
                    'status' => 422,
                ];
            }

            $now = now();
            $oldValues = [
                'status' => $previousStatus,
                'order_payment_status' => $order->payment_status,
                'transaction_reference' => $lockedPayment->transaction_reference,
            ];

            $lockedPayment->forceFill([
                'status' => $requestedStatus,
                'transaction_reference' => $validated['transaction_reference'] ?? $lockedPayment->transaction_reference,
                'verified_by' => $request->user()->id,
                'paid_at' => $requestedStatus === 'paid' ? $now : $lockedPayment->paid_at,
            ])->save();

            $order->forceFill([
                'payment_status' => $requestedStatus,
            ])->save();

            if ($requestedStatus === 'paid' && $lockedPayment->payment_method !== 'cash_on_delivery') {
                app(PaymentLedgerService::class)->recordOnlinePaymentPaid(
                    $lockedPayment,
                    $order,
                    $request->user()->id
                );
            }

            if ($previousStatus !== $requestedStatus) {
                PaymentStatusUpdated::dispatch(
                    $lockedPayment,
                    $previousStatus,
                    $requestedStatus,
                    $now->toIso8601String()
                );
            }

            if (in_array($requestedStatus, ['paid', 'partially_refunded', 'refunded'], true) && $order->order_status === 'delivered') {
                $statusService->transition($order->refresh(), 'completed', $request->user(), 'Payment verified and delivered order completed.');
            }

            $this->audit->record(
                $request,
                'payment.status.updated',
                'payments',
                $lockedPayment,
                $oldValues,
                [
                    'status' => $requestedStatus,
                    'order_payment_status' => $order->refresh()->payment_status,
                    'transaction_reference' => $lockedPayment->refresh()->transaction_reference,
                ]
            );

            return ['data' => $lockedPayment->refresh()->load('order')];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        if (($result['data']->status ?? null) === 'paid') {
            $dispatchService->dispatchNextForOrder($result['data']->order);
        }

        return response()->json($result);
    }

    public function paymentReceipt(Payment $payment): StreamedResponse
    {
        abort_unless($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->download(
            $payment->receipt_path,
            $payment->receipt_original_name ?: 'order-payment-receipt'
        );
    }
}
