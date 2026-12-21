<?php

namespace App\Http\Controllers\Delivery;

use App\Events\PaymentStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\DeliveryEarningService;
use App\Services\Finance\PaymentLedgerService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class DeliveryOrderController extends Controller
{
    /**
     * Allowed delivery status transitions.
     *
     * @var array<string, list<string>>
     */
    private const DELIVERY_TRANSITIONS = [
        'assigned' => ['accepted', 'failed'],
        'accepted' => ['picked_up', 'failed'],
        'picked_up' => ['on_the_way', 'failed'],
        'on_the_way' => ['delivered', 'failed'],
        'delivered' => [],
        'failed' => [],
    ];

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.delivery.deliveries.index');
        }

        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $deliveries = $profile->deliveries()
            ->with([
                'order:id,order_number,restaurant_branch_id,order_status,payment_method,total_amount,recipient_name,recipient_phone,delivery_address,delivery_latitude,delivery_longitude',
                'order.branch:id,name,address,latitude,longitude',
            ])
            ->latest('assigned_at')
            ->get();

        return response()->json(['data' => $deliveries]);
    }

    public function updateStatus(
        Request $request,
        Delivery $delivery,
        OrderStatusService $statusService,
        DeliveryEarningService $earningService
    ): JsonResponse {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile || $delivery->delivery_partner_id !== $profile->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['accepted', 'picked_up', 'on_the_way', 'delivered', 'failed'])],
            'remarks' => ['nullable', 'string', 'max:500'],
            'cash_collected' => ['nullable', 'numeric', 'min:0'],
        ]);

        $newStatus = $validated['status'];

        try {
            $updated = DB::transaction(function () use ($delivery, $newStatus, $validated, $request, $statusService, $earningService) {
                $lockedDelivery = Delivery::query()
                    ->whereKey($delivery->id)
                    ->lockForUpdate()
                    ->with('order')
                    ->firstOrFail();

                $allowed = self::DELIVERY_TRANSITIONS[$lockedDelivery->status] ?? [];
                if (! in_array($newStatus, $allowed, true)) {
                    throw new InvalidArgumentException(
                        "Invalid delivery status transition from [{$lockedDelivery->status}] to [{$newStatus}]."
                    );
                }

                $updates = ['status' => $newStatus];

                if ($newStatus === 'accepted' && $lockedDelivery->accepted_at === null) {
                    $updates['accepted_at'] = now();
                }

                if ($newStatus === 'picked_up' && $lockedDelivery->picked_up_at === null) {
                    $updates['picked_up_at'] = now();
                }

                if ($newStatus === 'delivered' && $lockedDelivery->delivered_at === null) {
                    $updates['delivered_at'] = now();
                }

                if ($newStatus === 'failed' && isset($validated['remarks'])) {
                    $updates['failure_reason'] = $validated['remarks'];
                }

                $lockedDelivery->forceFill($updates)->save();

                $order = $lockedDelivery->order;

                if (in_array($newStatus, ['picked_up', 'on_the_way', 'delivered', 'failed'], true)) {
                    $statusService->transition($order, $newStatus, $request->user(), $validated['remarks'] ?? null);
                }

                if ($newStatus === 'failed' && $order->payment_method === 'cash_on_delivery') {
                    $now = now();
                    $pendingCod = $order->payments()
                        ->where('payment_method', 'cash_on_delivery')
                        ->where('status', 'pending')
                        ->get();

                    foreach ($pendingCod as $codPayment) {
                        $codPayment->forceFill(['status' => 'failed'])->save();
                        PaymentStatusUpdated::dispatch($codPayment, 'pending', 'failed', $now->toIso8601String());
                    }

                    $order->forceFill(['payment_status' => 'failed'])->save();
                }

                if ($newStatus === 'delivered') {
                    if ($order->payment_method === 'cash_on_delivery' && array_key_exists('cash_collected', $validated) && $validated['cash_collected'] !== null) {
                        if (round((float) $validated['cash_collected'], 2) + 0.001 < round((float) $order->total_amount, 2)) {
                            throw new InvalidArgumentException('Collected COD cash cannot be less than the order total payable.');
                        }
                    }
                    if ($lockedDelivery->earning_settled_at === null) {
                        $settled = $earningService->calculateForCompletedDelivery($lockedDelivery);
                        $lockedDelivery->forceFill([
                            'delivery_earning' => $settled['delivery_earning'],
                            'distance_km' => $settled['distance_km'],
                            'distance_source' => $settled['distance_source'],
                            'earning_settled_at' => now(),
                        ])->save();
                    }

                    $order->refresh();

                    if ($order->payment_method === 'cash_on_delivery') {
                        $now = now();
                        $pendingCodPayments = $order->payments()
                            ->where('payment_method', 'cash_on_delivery')
                            ->where('status', 'pending')
                            ->get();

                        foreach ($pendingCodPayments as $codPayment) {
                            $codPayment->forceFill([
                                'status' => 'paid',
                                'paid_at' => $now,
                                'verified_by' => $request->user()->id,
                            ])->save();

                            PaymentStatusUpdated::dispatch(
                                $codPayment,
                                'pending',
                                'paid',
                                $now->toIso8601String()
                            );
                        }

                        $order->forceFill(['payment_status' => 'paid'])->save();

                        app(PaymentLedgerService::class)->recordCodCollection(
                            $order,
                            $lockedDelivery,
                            $pendingCodPayments->first() ?? $order->payments()->where('payment_method', 'cash_on_delivery')->latest('id')->first(),
                            $request->user()->id
                        );

                        $statusService->transition($order->refresh(), 'completed', $request->user(), 'COD collected and order completed.');
                    } elseif ($order->payment_status === 'paid') {
                        $statusService->transition($order, 'completed', $request->user(), 'Paid order delivered and completed.');
                    }
                }

                return $lockedDelivery->refresh()->load('order');
            });
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $updated]);
    }
}
