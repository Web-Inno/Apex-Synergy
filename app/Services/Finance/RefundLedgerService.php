<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTaxDetail;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\TaxLiability;
use Illuminate\Support\Facades\DB;

class RefundLedgerService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    public function recordRefundProcessed(
        Refund $refund,
        Payment $payment,
        ?Order $order,
        int $actorId
    ): FinancialTransaction {
        return DB::transaction(function () use ($refund, $payment, $order, $actorId): FinancialTransaction {
            $existing = FinancialTransaction::query()
                ->whereIn('idempotency_key', [
                    'refund:'.$refund->id.':processed',
                    'refund:'.$refund->id.':tax_refund',
                ])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $order?->loadMissing('branch');
            $restaurantProfileId = $order?->branch?->restaurant_profile_id;
            $amount = round((float) $refund->amount, 2);
            $hasAllocation = $refund->allocation_snapshot !== null;

            $taxRefundAmount = 0.0;
            if ($order !== null && $amount > 0) {
                $taxRefundAmount = $this->applyTaxRefund($refund, $order, $amount, $hasAllocation);
            }

            $netExTaxRefund = max(0.0, round($amount - $taxRefundAmount, 2));

            $taxTx = null;
            if ($taxRefundAmount > 0) {
                $taxTx = $this->ledger->record([
                    'order_id' => $order?->id,
                    'user_id' => $order?->customer_id,
                    'customer_id' => $order?->customer_id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'transaction_type' => FinancialTransaction::TYPE_TAX_REFUND,
                    'amount' => $taxRefundAmount,
                    'reference' => 'TAXRFD-'.($order?->order_number ?? $payment->id).'-'.$refund->id,
                    'idempotency_key' => 'refund:'.$refund->id.':tax_refund',
                    'source_type' => Refund::class,
                    'source_id' => $refund->id,
                    'description' => 'Tax reversal for refund #'.$refund->id,
                    'created_by' => $actorId,
                ], [
                    ['account_code' => '2400', 'account_name' => 'Tax Payable Liability', 'debit' => $taxRefundAmount, 'memo' => 'Reverse accrued tax for refund #'.$refund->id],
                    ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $taxRefundAmount, 'memo' => 'Refund tax portion #'.$refund->id],
                ]);
            }

            $refundTx = null;
            if ($netExTaxRefund > 0) {
                $refundTx = $this->ledger->record([
                    'order_id' => $order?->id,
                    'user_id' => $order?->customer_id,
                    'customer_id' => $order?->customer_id,
                    'restaurant_profile_id' => $restaurantProfileId,
                    'transaction_type' => FinancialTransaction::TYPE_REFUND,
                    'amount' => $netExTaxRefund,
                    'reference' => 'RFD-'.($order?->order_number ?? $payment->id).'-'.$refund->id,
                    'idempotency_key' => 'refund:'.$refund->id.':processed',
                    'source_type' => Refund::class,
                    'source_id' => $refund->id,
                    'description' => 'Processed refund #'.$refund->id.' for payment #'.$payment->id,
                    'created_by' => $actorId,
                ], [
                    [
                        'account_code' => '4090',
                        'account_name' => 'Refunds & Allowances',
                        'debit' => $netExTaxRefund,
                        'memo' => 'Refund #'.$refund->id.' issued to customer',
                    ],
                    [
                        'account_code' => '1000',
                        'account_name' => 'Platform Cash / Bank',
                        'credit' => $netExTaxRefund,
                        'memo' => 'Refund #'.$refund->id.' disbursed',
                    ],
                ]);
            }

            $this->applyRestaurantAdjustment($refund, $order, $restaurantProfileId, $amount, $hasAllocation, $actorId);
            $this->applyCommissionAdjustment($refund, $order, $hasAllocation, $actorId);
            $this->applyItemQuantityRefund($refund, $hasAllocation);

            return $refundTx ?? $taxTx;
        });
    }

    private function applyTaxRefund(Refund $refund, Order $order, float $amount, bool $hasAllocation): float
    {
        $taxDetails = OrderTaxDetail::query()
            ->where('order_id', $order->id)
            ->lockForUpdate()
            ->get();

        if ($taxDetails->isEmpty()) {
            return 0.0;
        }

        $taxRefundCents = 0;

        if ($hasAllocation) {
            $remainingToAllocateCents = max(0, $this->toCents($refund->tax_refund_amount));

            foreach ($taxDetails as $detail) {
                if ($remainingToAllocateCents <= 0) {
                    break;
                }

                $remainingTaxCents = max(0, $this->toCents($detail->tax_amount) - $this->toCents($detail->refunded_tax_amount));
                $portionCents = min($remainingTaxCents, $remainingToAllocateCents);

                if ($portionCents <= 0) {
                    continue;
                }

                $portion = round($portionCents / 100, 2);
                $this->applyTaxDetailRefund($detail, $order, $portion);
                $taxRefundCents += $portionCents;
                $remainingToAllocateCents -= $portionCents;
            }

            return round($taxRefundCents / 100, 2);
        }

        if ((float) $order->total_amount <= 0 || (float) $order->tax_amount <= 0) {
            return 0.0;
        }

        $ratio = min(1.0, $amount / (float) $order->total_amount);

        foreach ($taxDetails as $detail) {
            $remainingTax = max(0.0, round((float) $detail->tax_amount - (float) $detail->refunded_tax_amount, 2));
            $portion = min($remainingTax, round((float) $detail->tax_amount * $ratio, 2));

            if ($portion > 0) {
                $this->applyTaxDetailRefund($detail, $order, $portion);
                $taxRefundCents += $this->toCents($portion);
            }
        }

        return round($taxRefundCents / 100, 2);
    }

    private function applyTaxDetailRefund(OrderTaxDetail $detail, Order $order, float $portion): void
    {
        $detail->forceFill([
            'refunded_tax_amount' => round((float) $detail->refunded_tax_amount + $portion, 2),
        ])->save();

        $liability = TaxLiability::query()
            ->where('order_id', $order->id)
            ->where('transaction_type', $detail->transaction_type)
            ->lockForUpdate()
            ->first();

        if ($liability === null) {
            return;
        }

        $newRefunded = round((float) $liability->refunded_amount + $portion, 2);
        $liability->forceFill([
            'refunded_amount' => $newRefunded,
            'status' => $newRefunded >= (float) $liability->tax_amount - 0.001
                ? TaxLiability::STATUS_REVERSED
                : $liability->status,
        ])->save();
    }

    private function applyRestaurantAdjustment(
        Refund $refund,
        ?Order $order,
        ?int $restaurantProfileId,
        float $amount,
        bool $hasAllocation,
        int $actorId
    ): void {
        if ($order === null || $restaurantProfileId === null || (float) $order->restaurant_earning <= 0) {
            return;
        }

        if ($hasAllocation) {
            if (in_array($order->order_status, ['cancelled', 'rejected', 'failed'], true)) {
                return;
            }

            $clawback = round((float) $refund->restaurant_adjustment_amount, 2);
            if ($clawback <= 0) {
                return;
            }

            $this->recordRestaurantClawback($order, $refund, $clawback, $actorId);

            return;
        }

        $hasPostedRestaurantEarning = FinancialTransaction::query()
            ->where('order_id', $order->id)
            ->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->exists();

        if (! $hasPostedRestaurantEarning || (float) $order->total_amount <= 0) {
            return;
        }

        $ratio = min(1.0, $amount / (float) $order->total_amount);
        $clawback = round((float) $order->restaurant_earning * $ratio, 2);

        if ($clawback > 0) {
            $this->recordRestaurantClawback($order, $refund, $clawback, $actorId);
        }
    }

    private function recordRestaurantClawback(Order $order, Refund $refund, float $clawback, int $actorId): void
    {
        $this->ledger->record([
            'order_id' => $order->id,
            'restaurant_profile_id' => $order->branch?->restaurant_profile_id,
            'customer_id' => $order->customer_id,
            'transaction_type' => FinancialTransaction::TYPE_ADJUSTMENT,
            'amount' => -$clawback,
            'reference' => 'RFD-ADJ-'.$order->order_number.'-'.$refund->id,
            'idempotency_key' => 'refund:'.$refund->id.':restaurant_clawback',
            'source_type' => Refund::class,
            'source_id' => $refund->id,
            'description' => 'Restaurant earning adjustment for refund #'.$refund->id,
            'created_by' => $actorId,
        ], [
            [
                'account_code' => '2100',
                'account_name' => 'Restaurant Payable',
                'debit' => $clawback,
                'memo' => 'Clawback for refund #'.$refund->id,
            ],
            [
                'account_code' => '4090',
                'account_name' => 'Refunds & Allowances',
                'credit' => $clawback,
                'memo' => 'Offset refund #'.$refund->id,
            ],
        ]);
    }

    private function applyCommissionAdjustment(
        Refund $refund,
        ?Order $order,
        bool $hasAllocation,
        int $actorId
    ): void {
        if (! $hasAllocation || $order === null) {
            return;
        }

        $commissionAdjustment = round((float) $refund->commission_adjustment_amount, 2);
        if ($commissionAdjustment <= 0) {
            return;
        }

        $this->ledger->record([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'transaction_type' => FinancialTransaction::TYPE_ADJUSTMENT,
            'amount' => -$commissionAdjustment,
            'reference' => 'RFD-COMM-'.$order->order_number.'-'.$refund->id,
            'idempotency_key' => 'refund:'.$refund->id.':commission_adjustment',
            'source_type' => Refund::class,
            'source_id' => $refund->id,
            'description' => 'Platform commission adjustment for refund #'.$refund->id,
            'created_by' => $actorId,
        ], [
            [
                'account_code' => '4010',
                'account_name' => 'Commission Revenue',
                'debit' => $commissionAdjustment,
                'memo' => 'Reverse commission for refund #'.$refund->id,
            ],
            [
                'account_code' => '4090',
                'account_name' => 'Refunds & Allowances',
                'credit' => $commissionAdjustment,
                'memo' => 'Commission offset for refund #'.$refund->id,
            ],
        ]);
    }

    private function applyItemQuantityRefund(Refund $refund, bool $hasAllocation): void
    {
        if (! $hasAllocation || $refund->order_item_id === null || (int) $refund->quantity <= 0) {
            return;
        }

        $item = OrderItem::query()
            ->whereKey($refund->order_item_id)
            ->lockForUpdate()
            ->first();

        if ($item === null) {
            return;
        }

        $item->forceFill([
            'refunded_quantity' => min(
                (int) $item->quantity,
                (int) $item->refunded_quantity + (int) $refund->quantity
            ),
        ])->save();
    }

    private function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }
}
