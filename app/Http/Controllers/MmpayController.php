<?php

namespace App\Http\Controllers;

use App\Events\PaymentStatusUpdated;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Finance\PaymentLedgerService;
use App\Services\MmpayCollectionService;
use App\Services\MmpayService;
use App\Services\OrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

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
                $cachedQr = Cache::get("mmpay_qr_{$existingPending->gateway_order_id}");

                if (! is_string($cachedQr) || $cachedQr === '') {
                    try {
                        $remote = $mmpay->getTransaction($existingPending->gateway_order_id);
                        $cachedQr = is_string($remote['qr'] ?? null) ? $remote['qr'] : null;
                        if ($cachedQr) {
                            Cache::put("mmpay_qr_{$existingPending->gateway_order_id}", $cachedQr, now()->addMinutes(30));
                        }
                    } catch (Throwable) {
                        $cachedQr = null;
                    }
                }

                return [
                    'order_id' => $existingPending->gateway_order_id,
                    'amount_mmk' => (int) ($existingPending->amount_mmk ?? round((float) $existingPending->amount)),
                    'status' => $existingPending->status,
                    'qr' => $cachedQr,
                    'vendor_qr_ref_id' => $existingPending->mmpay_transaction_ref,
                    'internal_order_id' => $lockedOrder->id,
                ];
            }

            $amountMmk = (int) round((float) $lockedOrder->total_amount);
            if ($amountMmk < 1000) {
                return ['error' => 'MMQR requires a minimum payable amount of 1,000 MMK.', 'status' => 422];
            }

            $gatewayOrderId = "ORD-{$lockedOrder->id}-".now()->timestamp;
            $items = $lockedOrder->items->map(fn ($item): array => [
                'name' => $item->item_name,
                'amount' => (int) round((float) $item->unit_price),
                'quantity' => (int) $item->quantity,
            ])->values()->all();

            $hasItemBelowMinimum = collect($items)->contains(fn (array $item): bool => ($item['amount'] ?? 0) < 1000);

            if ($items === [] || $hasItemBelowMinimum) {
                $items = [[
                    'name' => 'Order '.$lockedOrder->order_number,
                    'amount' => $amountMmk,
                    'quantity' => 1,
                ]];
            }

            try {
                $gatewayResponse = $mmpay->createOrder(
                    $gatewayOrderId,
                    $amountMmk,
                    $items,
                    null,
                    'HuHu Order '.$lockedOrder->order_number
                );
            } catch (RuntimeException $e) {
                return ['error' => $e->getMessage(), 'status' => 502];
            } catch (Throwable $e) {
                Log::error('Unexpected MMQR payment creation failure', [
                    'order_id' => $lockedOrder->id,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'error' => 'MMQR payment service is temporarily unavailable. Please try again or choose another payment method.',
                    'status' => 502,
                ];
            }

            $vendorQrRefId = $gatewayResponse['vendorQrRefId']
                ?? $gatewayResponse['transactionRefId']
                ?? $gatewayResponse['transactionRef']
                ?? null;
            $qr = is_string($gatewayResponse['qr'] ?? null) ? $gatewayResponse['qr'] : null;

            if ($qr !== null) {
                Cache::put("mmpay_qr_{$gatewayOrderId}", $qr, now()->addMinutes(30));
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
                    'mmpay_transaction_ref' => $vendorQrRefId ?? $payment->mmpay_transaction_ref,
                    'transaction_reference' => $vendorQrRefId ?? $payment->transaction_reference,
                    'amount' => $amountMmk,
                    'amount_mmk' => $amountMmk,
                ])->save();
            } else {
                $payment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'gateway_order_id' => $gatewayOrderId,
                    'mmpay_transaction_ref' => $vendorQrRefId,
                    'transaction_reference' => $vendorQrRefId,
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
                'qr' => $qr,
                'vendor_qr_ref_id' => $payment->mmpay_transaction_ref,
                'internal_order_id' => $lockedOrder->id,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        return response()->json(['data' => $result]);
    }

    public function status(
        Request $request,
        string $gatewayOrderId,
        MmpayService $mmpay,
        PaymentLedgerService $ledger,
        OrderStatusService $statusService
    ): JsonResponse {
        $payment = Payment::query()
            ->with('order:id,customer_id,order_number,order_status,payment_status')
            ->where('gateway_order_id', $gatewayOrderId)
            ->firstOrFail();

        abort_unless($payment->order && $payment->order->customer_id === $request->user()->id, 403);

        if ($payment->status === 'pending' && $request->boolean('sync')) {
            try {
                $remote = $mmpay->getTransaction($gatewayOrderId);
                $remoteStatus = strtoupper((string) ($remote['status'] ?? ''));
                $remoteRef = $remote['vendorQrRefId']
                    ?? $remote['transactionRefId']
                    ?? $remote['transactionRef']
                    ?? null;

                if ($remoteStatus !== '' && $remoteStatus !== 'PENDING') {
                    $this->applyGatewayOutcome($gatewayOrderId, $remoteStatus, $remoteRef, $ledger, $statusService);
                    $payment->refresh()->load('order:id,customer_id,order_number,order_status,payment_status');
                }
            } catch (Throwable) {
                // Keep returning the persisted local status when remote sync is unavailable.
            }
        }

        return response()->json([
            'data' => [
                'order_id' => $payment->gateway_order_id,
                'amount_mmk' => (int) ($payment->amount_mmk ?? round((float) $payment->amount)),
                'status' => $payment->status,
                'vendor_qr_ref_id' => $payment->mmpay_transaction_ref,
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
        OrderStatusService $statusService,
        MmpayCollectionService $collections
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
        $transactionRef = $payload['vendorQrRefId']
            ?? $payload['transactionRefId']
            ?? $payload['transactionRef']
            ?? $payload['transaction_ref']
            ?? $payload['mmpay_transaction_ref']
            ?? null;

        if ($gatewayOrderId === '' || $incomingStatus === '') {
            return response()->json(['message' => 'Missing orderId or status.'], 422);
        }

        $outcome = $this->applyGatewayOutcome($gatewayOrderId, $incomingStatus, $transactionRef, $ledger, $statusService);

        if (! $outcome['found']) {
            $outcome = $collections->handleGatewayOutcome($gatewayOrderId, $incomingStatus, $payload);
        }

        if (! $outcome['found']) {
            return response()->json(['message' => 'Payment record not found.'], 404);
        }

        Log::info('MMPay webhook processed', [
            'gateway_order_id' => $gatewayOrderId,
            'status' => $outcome['status'],
            'idempotent' => $outcome['idempotent'],
        ]);

        return response()->json(['received' => true]);
    }

    /**
     * @return array{found: bool, status?: string, idempotent?: bool}
     */
    private function applyGatewayOutcome(
        string $gatewayOrderId,
        string $incomingStatus,
        ?string $transactionRef,
        PaymentLedgerService $ledger,
        OrderStatusService $statusService
    ): array {
        return DB::transaction(function () use ($gatewayOrderId, $incomingStatus, $transactionRef, $ledger, $statusService): array {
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
                'transaction_reference' => $transactionRef ?? $payment->transaction_reference,
            ])->save();

            if ($order && in_array($mappedStatus, ['failed', 'expired'], true)) {
                $order->forceFill(['payment_status' => 'failed'])->save();
            }

            DB::afterCommit(function () use ($payment, $previousStatus, $mappedStatus): void {
                PaymentStatusUpdated::dispatch($payment, $previousStatus, $mappedStatus, now()->toIso8601String());
            });

            return ['found' => true, 'status' => $mappedStatus, 'idempotent' => false];
        });
    }
}
