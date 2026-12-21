<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\Order;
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
            $order?->loadMissing('branch');
            $restaurantProfileId = $order?->branch?->restaurant_profile_id;
            $amount = round((float) $refund->amount, 2);

            $taxRefundAmount = 0.0;
            if ($order !== null && (float) $order->total_amount > 0 && (float) $order->tax_amount > 0) {
                $ratio = min(1.0, $amount / (float) $order->total_amount);
                $taxDetails = OrderTaxDetail::query()->where('order_id', $order->id)->lockForUpdate()->get();

                foreach ($taxDetails as $detail) {
                    $remainingTax = max(0.0, round((float) $detail->tax_amount - (float) $detail->refunded_tax_amount, 2));
                    $portion = min($remainingTax, round((float) $detail->tax_amount * $ratio, 2));
                    if ($portion > 0) {
                        $detail->forceFill([
                            'refunded_tax_amount' => round((float) $detail->refunded_tax_amount + $portion, 2),
                        ])->save();
                        $taxRefundAmount = round($taxRefundAmount + $portion, 2);

                        $liability = TaxLiability::query()
                            ->where('order_id', $order->id)
                            ->where('transaction_type', $detail->transaction_type)
                            ->lockForUpdate()
                            ->first();

                        if ($liability !== null) {
                            $newRefunded = round((float) $liability->refunded_amount + $portion, 2);
                            $liability->forceFill([
                                'refunded_amount' => $newRefunded,
                                'status' => $newRefunded >= (float) $liability->tax_amount - 0.001
                                    ? TaxLiability::STATUS_REVERSED
                                    : $liability->status,
                            ])->save();
                        }
                    }
                }
            }

            $netExTaxRefund = max(0.0, round($amount - $taxRefundAmount, 2));

            if ($taxRefundAmount > 0) {
                $this->ledger->record([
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

            // If order completion earnings were already posted, record proportional restaurant payable adjustment
            if ($order !== null && $restaurantProfileId !== null && (float) $order->total_amount > 0) {
                $hasPostedRestaurantEarning = FinancialTransaction::query()
                    ->where('order_id', $order->id)
                    ->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)
                    ->where('status', FinancialTransaction::STATUS_POSTED)
                    ->exists();

                if ($hasPostedRestaurantEarning && (float) $order->restaurant_earning > 0) {
                    $ratio = min(1.0, $amount / (float) $order->total_amount);
                    $clawback = round((float) $order->restaurant_earning * $ratio, 2);

                    if ($clawback > 0) {
                        $this->ledger->record([
                            'order_id' => $order->id,
                            'restaurant_profile_id' => $restaurantProfileId,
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
                }
            }

            return $refundTx;
        });
    }
}
