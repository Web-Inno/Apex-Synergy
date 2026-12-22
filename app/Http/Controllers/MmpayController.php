<?php

namespace App\Http\Controllers;

use App\Events\PaymentStatusUpdated;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Finance\PaymentLedgerService;
use App\Services\MmpayService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MmpayController extends Controller
{
    public function createPayment(Request $request, MmpayService $mmpay): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::query()
            ->with('items')
            ->where('customer_id', $request->user()->id)
            ->findOrFail($validated['order_id']);

        if ($order->payment_status === 'paid') {
            return response()->json([
                'message' => 'This order has already been paid.',
            ], 422);
        }

        if (in_array($order->order_status, ['cancelled', 'rejected', 'failed'], true)) {
            return response()->json([
                'message' => 'Cancelled or closed orders cannot be paid.',
            ], 422);
        }

        $result = DB::transaction(function () use ($order, $mmpay): array {
            $lockedOrder = Order::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingPending = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('payment_method', 'mmqr')
                ->where('status', 'pending')
                ->whereNotNull('gateway_order_id')
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                return [
                    'order_id' => $existingPending->gateway_order_id,
                    'amount_mmk' => (int) ($existingPending->amount_mmk ?? round((float) $existingPending->amount)),
                    'status' => $existingPending->status,
                    'internal_order_id' => $lockedOrder->id,
                ];
            }

            $amountMmk = (int) round((float) $lockedOrder->total_amount);
            if ($amountMmk <= 0) {
                return ['error' => 'Order payable amount must be greater than 0 MMK.', 'status' => 422];
            }

            $gatewayOrderId = "ORD-{$lockedOrder->id}-".now()->timestamp;
            $items = $lockedOrder->items->map(fn ($item): array => [
                'name' => $item->item_name,
                'amount' => (int) round((float) $item->unit_price),
                'quantity' => (int) $item->quantity,
            ])->values()->all();

            if ($items === []) {
                $items = [[
                    'name' => 'Order '.$lockedOrder->order_number,
                    'amount' => $amountMmk,
                    'quantity' => 1,
                ]];
            }

            try {
                $mmpay->createOrder($gatewayOrderId, $amountMmk, $items, route('mmpay.webhook'));
            } catch (RuntimeException $e) {
                return ['error' => $e->getMessage(), 'status' => 502];
            }

            $payment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($payment) {
                $payment->forceFill([
                    'payment_method' => 'mmqr',
                    'gateway_order_id' => $gatewayOrderId,
                    'amount' => $amountMmk,
                    'amount_mmk' => $amountMmk,
                ])->save();
            } else {
                $payment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'gateway_order_id' => $gatewayOrderId,
                    'payment_method' => 'mmqr',
                    'amount' => $amountMmk,
                    'amount_mmk' => $amountMmk,
                    'status' => 'pending',
                ]);
            }

            return [
                'order_id' => $payment->gateway_order_id,
                'amount_mmk' => (int) $payment->amount_mmk,
                'status' => $payment->status,
                'internal_order_id' => $lockedOrder->id,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json(['data' => $result]);
    }

    public function status(Request $request, string $gatewayOrderId): JsonResponse
    {
        $payment = Payment::query()
            ->with('order:id,customer_id,order_number,order_status,payment_status')
            ->where('gateway_order_id', $gatewayOrderId)
            ->firstOrFail();

        abort_unless($payment->order && $payment->order->customer_id === $request->user()->id, 403);

        return response()->json([
            'data' => [
                'order_id' => $payment->gateway_order_id,
                'amount_mmk' => (int) ($payment->amount_mmk ?? round((float) $payment->amount)),
                'status' => $payment->status,
                'order_payment_status' => $payment->order->payment_status,
                'order_status' => $payment->order->order_status,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'internal_order_id' => $payment->order_id,
            ],
        ]);
    }

    public function webhook(
        Request $request,
        MmpayService $mmpay,
        PaymentLedgerService $ledger,
        OrderStatusService $statusService
    ): JsonResponse {
        $nonce = (string) $request->header('X-Mmpay-Nonce', '');
        $signature = (string) $request->header('X-Mmpay-Signature', '');
        $rawBody = $request->getContent();

        if (! $mmpay->verifyWebhookSignature($rawBody, $nonce, $signature)) {
            Log::warning('MMPay webhook rejected due to invalid signature.');

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all();
        $gatewayOrderId = (string) ($payload['orderId'] ?? $payload['order_id'] ?? '');
        $incomingStatus = strtoupper((string) ($payload['status'] ?? ''));
        $transactionRef = $payload['transactionRef']
            ?? $payload['transaction_ref']
            ?? $payload['mmpay_transaction_ref']
            ?? null;

        if ($gatewayOrderId === '' || $incomingStatus === '') {
            return response()->json(['message' => 'Missing orderId or status.'], 422);
        }

        $outcome = DB::transaction(function () use ($gatewayOrderId, $incomingStatus, $transactionRef, $ledger, $statusService): array {
            $payment = Payment::query()
                ->where('gateway_order_id', $gatewayOrderId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return ['found' => false];
            }

            $order = Order::query()
                ->with('branch')
                ->whereKey($payment->order_id)
                ->lockForUpdate()
                ->first();

            $previousStatus = $payment->status;

            if ($incomingStatus === 'SUCCESS') {
                if ($previousStatus === 'paid') {
                    return ['found' => true, 'status' => 'paid', 'idempotent' => true];
                }

                $now = now();
                $payment->forceFill([
                    'status' => 'paid',
                    'paid_at' => $payment->paid_at ?? $now,
                    'mmpay_transaction_ref' => $transactionRef ?? $payment->mmpay_transaction_ref,
                    'transaction_reference' => $transactionRef ?? $payment->transaction_reference,
                ])->save();

                if ($order) {
                    $order->forceFill(['payment_status' => 'paid'])->save();
                    $ledger->recordOnlinePaymentPaid($payment, $order);

                    if ($order->order_status === 'delivered') {
                        $statusService->transition(
                            $order->refresh(),
                            'completed',
                            null,
                            'MMQR payment confirmed via MyanMyanPay webhook.'
                        );
                    }
                }

                DB::afterCommit(function () use ($payment, $previousStatus, $now): void {
                    PaymentStatusUpdated::dispatch($payment, $previousStatus, 'paid', $now->toIso8601String());
                });

                return ['found' => true, 'status' => 'paid', 'idempotent' => false];
            }

            $mappedStatus = match ($incomingStatus) {
                'FAILED' => 'failed',
                'CANCELLED' => 'cancelled',
                'EXPIRED' => 'expired',
                default => null,
            };

            if ($mappedStatus === null || $previousStatus === 'paid') {
                return ['found' => true, 'status' => $previousStatus, 'idempotent' => true];
            }

            $payment->forceFill([
                'status' => $mappedStatus,
                'mmpay_transaction_ref' => $transactionRef ?? $payment->mmpay_transaction_ref,
            ])->save();

            if ($order && in_array($mappedStatus, ['failed', 'expired'], true)) {
                $order->forceFill(['payment_status' => 'failed'])->save();
            }

            $now = now();
            DB::afterCommit(function () use ($payment, $previousStatus, $mappedStatus, $now): void {
                PaymentStatusUpdated::dispatch($payment, $previousStatus, $mappedStatus, $now->toIso8601String());
            });

            return ['found' => true, 'status' => $mappedStatus, 'idempotent' => false];
        });

        Log::info('MMPay webhook processed', [
            'gateway_order_id' => $gatewayOrderId,
            'incoming_status' => $incomingStatus,
            'result' => $outcome['status'] ?? 'not_found',
            'transaction_ref' => $transactionRef,
        ]);

        return response()->json(['received' => true]);
    }
}
