<?php

namespace App\Services\Finance;

use App\Models\CodRemittance;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\OrderTaxDetail;
use App\Models\Refund;
use App\Models\Settlement;
use App\Models\TaxLiability;
use App\Models\TaxRemittance;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FinancialReconciliationService
{
    public function __construct(
        private readonly FinancialLedgerService $ledger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function taxSummary(): array
    {
        $accrued = (float) TaxLiability::query()
            ->where('status', TaxLiability::STATUS_ACCRUED)
            ->selectRaw('COALESCE(SUM(tax_amount - refunded_amount), 0) as net_accrued')
            ->value('net_accrued');

        $remitted = (float) TaxRemittance::query()
            ->where('status', 'remitted')
            ->sum('total_amount');

        $byTransactionType = OrderTaxDetail::query()
            ->selectRaw('transaction_type, COUNT(*) as count, SUM(taxable_base) as total_base, SUM(tax_amount) as total_tax, SUM(refunded_tax_amount) as total_refunded')
            ->groupBy('transaction_type')
            ->get();

        return [
            'accrued_liability' => round(max(0, $accrued), 2),
            'remitted_total' => round($remitted, 2),
            'by_transaction_type' => $byTransactionType,
        ];
    }

    /**
     * Remit accrued tax liabilities to the tax authority and post balanced ledger entry.
     *
     * @param  list<int>  $liabilityIds
     */
    public function remitLiabilities(
        array $liabilityIds,
        string $jurisdiction,
        int $adminUserId,
        ?string $paymentMethod = null,
        ?string $paymentReference = null,
        ?string $notes = null
    ): TaxRemittance {
        return DB::transaction(function () use ($liabilityIds, $jurisdiction, $adminUserId, $paymentMethod, $paymentReference, $notes): TaxRemittance {
            $liabilities = TaxLiability::query()
                ->whereIn('id', $liabilityIds)
                ->where('status', TaxLiability::STATUS_ACCRUED)
                ->lockForUpdate()
                ->get();

            if ($liabilities->isEmpty()) {
                throw new InvalidArgumentException('No accrued tax liabilities selected for remittance.');
            }

            if ($liabilities->contains(fn (TaxLiability $l) => $l->jurisdiction !== $jurisdiction)) {
                throw new InvalidArgumentException("Cross-jurisdiction tax remittance is prohibited (expected jurisdiction: {$jurisdiction}).");
            }

            $totalCents = 0;
            foreach ($liabilities as $liability) {
                $netCents = max(0, (int) round(((float) $liability->tax_amount - (float) $liability->refunded_amount) * 100));
                $totalCents += $netCents;
            }

            $totalAmount = round($totalCents / 100, 2);
            if ($totalAmount <= 0) {
                throw new InvalidArgumentException('Net remittable tax amount must be positive.');
            }

            $now = now();
            $remittance = TaxRemittance::create([
                'reference' => 'TAXREM-'.$now->format('Ymd').'-'.Str::upper(Str::random(6)),
                'jurisdiction' => $jurisdiction,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'payment_reference' => $paymentReference,
                'status' => 'remitted',
                'remitted_by' => $adminUserId,
                'remitted_at' => $now,
                'notes' => $notes,
            ]);

            $remittance->liabilities()->syncWithoutDetaching($liabilities->pluck('id')->all());

            TaxLiability::query()
                ->whereIn('id', $liabilities->pluck('id')->all())
                ->update(['status' => TaxLiability::STATUS_REMITTED]);

            $this->ledger->record([
                'transaction_type' => FinancialTransaction::TYPE_TAX_REMITTANCE,
                'amount' => $totalAmount,
                'reference' => $remittance->reference,
                'idempotency_key' => 'tax_remittance:'.$remittance->id,
                'source_type' => TaxRemittance::class,
                'source_id' => $remittance->id,
                'description' => "Tax remittance to {$jurisdiction} ({$remittance->reference})",
                'created_by' => $adminUserId,
            ], [
                ['account_code' => '2400', 'account_name' => 'Tax Payable Liability', 'debit' => $totalAmount, 'memo' => 'Tax remitted '.$remittance->reference],
                ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'credit' => $totalAmount, 'memo' => 'Tax payment '.$remittance->reference],
            ]);

            return $remittance->load('liabilities');
        });
    }

    /**
     * Cross-ledger financial reconciliation.
     *
     * Returns actionable discrepancies (financial integrity failures) separately
     * from unresolved cash liabilities (legitimate pending COD cash held by riders).
     *
     * @return array<string, mixed>
     */
    public function reconcile(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $discrepancies = [];

        $completedOrders = Order::query()
            ->where('order_status', 'completed')
            ->when($from !== null, fn ($q) => $q->where('completed_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->where('completed_at', '<=', $to))
            ->get();

        foreach ($completedOrders as $order) {
            $restaurantEarning = round((float) $order->restaurant_earning, 2);
            if ($restaurantEarning > 0 && ! FinancialTransaction::query()
                ->where('order_id', $order->id)
                ->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)
                ->where('status', FinancialTransaction::STATUS_POSTED)
                ->exists()) {
                $discrepancies[] = [
                    'type' => 'missing_restaurant_earning',
                    'severity' => 'high',
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'expected' => $restaurantEarning,
                    'actual' => 0.0,
                    'message' => "Completed order {$order->order_number} is missing its posted restaurant earning.",
                ];
            }

            $commission = round((float) $order->commission_amount, 2);
            if ($commission > 0 && ! FinancialTransaction::query()
                ->where('order_id', $order->id)
                ->where('transaction_type', FinancialTransaction::TYPE_COMMISSION_EARNING)
                ->where('status', FinancialTransaction::STATUS_POSTED)
                ->exists()) {
                $discrepancies[] = [
                    'type' => 'missing_commission_earning',
                    'severity' => 'high',
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'expected' => $commission,
                    'actual' => 0.0,
                    'message' => "Completed order {$order->order_number} is missing its posted commission earning.",
                ];
            }

            $riderEarning = round((float) ($order->delivery?->delivery_earning ?? 0), 2);
            if ($riderEarning > 0 && $order->delivery !== null && ! FinancialTransaction::query()
                ->where('order_id', $order->id)
                ->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)
                ->where('status', FinancialTransaction::STATUS_POSTED)
                ->exists()) {
                $discrepancies[] = [
                    'type' => 'missing_rider_earning',
                    'severity' => 'high',
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'expected' => $riderEarning,
                    'actual' => 0.0,
                    'message' => "Completed order {$order->order_number} is missing its posted rider earning.",
                ];
            }
        }

        $remittances = CodRemittance::query()->with('order')->get();
        foreach ($remittances as $remittance) {
            $collected = round((float) FinancialTransaction::query()
                ->where('transaction_type', FinancialTransaction::TYPE_COD_COLLECTION)
                ->where('source_type', CodRemittance::class)
                ->where('source_id', $remittance->id)
                ->sum('amount'), 2);

            $expectedCollected = round((float) $remittance->amount_collected, 2);

            if (abs($collected - $expectedCollected) > 0.01) {
                $discrepancies[] = [
                    'type' => 'cod_collection_mismatch',
                    'severity' => 'high',
                    'order_id' => $remittance->order_id,
                    'remittance_id' => $remittance->id,
                    'expected' => $expectedCollected,
                    'actual' => $collected,
                    'message' => "COD remittance #{$remittance->id} has collected cash of {$expectedCollected} but ledger COD collection entry is {$collected}.",
                ];
            }

            $remitted = round((float) FinancialTransaction::query()
                ->where('transaction_type', FinancialTransaction::TYPE_COD_REMITTANCE)
                ->where('source_type', CodRemittance::class)
                ->where('source_id', $remittance->id)
                ->sum('amount'), 2);

            $expectedRemitted = round((float) $remittance->amount_remitted, 2);

            if (abs($remitted - $expectedRemitted) > 0.01) {
                $discrepancies[] = [
                    'type' => 'cod_remittance_mismatch',
                    'severity' => 'high',
                    'order_id' => $remittance->order_id,
                    'remittance_id' => $remittance->id,
                    'expected' => $expectedRemitted,
                    'actual' => $remitted,
                    'message' => "COD remittance #{$remittance->id} records {$expectedRemitted} remitted but ledger COD remittance entry is {$remitted}.",
                ];
            }

            if ($remittance->status === CodRemittance::STATUS_VERIFIED
                && round((float) $remittance->amount_collected - (float) $remittance->amount_remitted, 2) > 0.01) {
                $discrepancies[] = [
                    'type' => 'verified_remittance_outstanding',
                    'severity' => 'high',
                    'order_id' => $remittance->order_id,
                    'remittance_id' => $remittance->id,
                    'expected' => 0.0,
                    'actual' => round((float) $remittance->amount_collected - (float) $remittance->amount_remitted, 2),
                    'message' => "Verified COD remittance #{$remittance->id} still has outstanding cash.",
                ];
            }
        }

        $processedRefunds = Refund::query()->where('status', Refund::STATUS_PROCESSED)->get();
        foreach ($processedRefunds as $refund) {
            $ledgerAmount = round((float) FinancialTransaction::query()
                ->where('source_type', Refund::class)
                ->where('source_id', $refund->id)
                ->whereIn('transaction_type', [
                    FinancialTransaction::TYPE_REFUND,
                    FinancialTransaction::TYPE_TAX_REFUND,
                ])
                ->sum('amount'), 2);

            $expectedRefund = round((float) $refund->amount, 2);

            if (abs($ledgerAmount - $expectedRefund) > 0.01) {
                $discrepancies[] = [
                    'type' => 'refund_ledger_mismatch',
                    'severity' => 'high',
                    'payment_id' => $refund->payment_id,
                    'refund_id' => $refund->id,
                    'expected' => $expectedRefund,
                    'actual' => $ledgerAmount,
                    'message' => "Processed refund #{$refund->id} is {$expectedRefund} but its ledger entries total {$ledgerAmount}.",
                ];
            }
        }

        $taxCollected = round((float) FinancialTransaction::query()
            ->where('transaction_type', FinancialTransaction::TYPE_TAX_COLLECTED)
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->sum('amount'), 2);
        $taxRefunded = round((float) FinancialTransaction::query()
            ->where('transaction_type', FinancialTransaction::TYPE_TAX_REFUND)
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->sum('amount'), 2);
        $ledgerNetTax = round($taxCollected - $taxRefunded, 2);
        $liabilityNetTax = round((float) TaxLiability::query()
            ->selectRaw('COALESCE(SUM(tax_amount - refunded_amount), 0) as net_tax')
            ->value('net_tax'), 2);

        if (abs($ledgerNetTax - $liabilityNetTax) > 0.01) {
            $discrepancies[] = [
                'type' => 'tax_ledger_mismatch',
                'severity' => 'high',
                'expected' => $liabilityNetTax,
                'actual' => $ledgerNetTax,
                'message' => "Net tax in ledger ({$ledgerNetTax}) does not match outstanding tax liability records ({$liabilityNetTax}).",
            ];
        }

        $settlements = Settlement::query()->with('transactions')->get();
        foreach ($settlements as $settlement) {
            $linkedTotal = round((float) $settlement->transactions->sum('amount'), 2);
            $expectedSettlement = round((float) $settlement->amount, 2);

            if (abs($linkedTotal - $expectedSettlement) > 0.01) {
                $discrepancies[] = [
                    'type' => 'settlement_total_mismatch',
                    'severity' => 'high',
                    'settlement_id' => $settlement->id,
                    'reference' => $settlement->reference,
                    'expected' => $expectedSettlement,
                    'actual' => $linkedTotal,
                    'message' => "Settlement {$settlement->reference} amount {$expectedSettlement} does not match its linked transactions total {$linkedTotal}.",
                ];
            }

            if ($expectedSettlement > 0 && $settlement->transactions->isEmpty()) {
                $discrepancies[] = [
                    'type' => 'settlement_missing_transactions',
                    'severity' => 'high',
                    'settlement_id' => $settlement->id,
                    'reference' => $settlement->reference,
                    'expected' => $expectedSettlement,
                    'actual' => 0.0,
                    'message' => "Settlement {$settlement->reference} has no linked ledger transactions.",
                ];
            }
        }

        $unresolvedCashLiabilities = $remittances
            ->filter(fn (CodRemittance $r) => in_array($r->status, [
                CodRemittance::STATUS_PENDING,
                CodRemittance::STATUS_SUBMITTED,
                CodRemittance::STATUS_DISPUTED,
            ], true))
            ->map(fn (CodRemittance $r) => [
                'remittance_id' => $r->id,
                'order_id' => $r->order_id,
                'delivery_partner_id' => $r->delivery_partner_id,
                'status' => $r->status,
                'amount_collected' => round((float) $r->amount_collected, 2),
                'outstanding_amount' => round((float) $r->amount_collected - (float) $r->amount_remitted, 2),
            ])
            ->filter(fn (array $item) => $item['outstanding_amount'] > 0)
            ->values()
            ->all();

        $pendingTransactions = FinancialTransaction::query()
            ->where('status', FinancialTransaction::STATUS_PENDING)
            ->get()
            ->map(fn (FinancialTransaction $tx) => [
                'transaction_id' => $tx->id,
                'order_id' => $tx->order_id,
                'transaction_type' => $tx->transaction_type,
                'amount' => round((float) $tx->amount, 2),
                'reference' => $tx->reference,
            ])
            ->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'period' => [
                'from' => $from?->toDateTimeString(),
                'to' => $to?->toDateTimeString(),
            ],
            'summary' => [
                'completed_orders_checked' => $completedOrders->count(),
                'cod_remittances_checked' => $remittances->count(),
                'processed_refunds_checked' => $processedRefunds->count(),
                'settlements_checked' => $settlements->count(),
                'discrepancy_count' => count($discrepancies),
                'unresolved_cash_liability_count' => count($unresolvedCashLiabilities),
            ],
            'is_clean' => count($discrepancies) === 0,
            'discrepancies' => $discrepancies,
            'unresolved_cash_liabilities' => $unresolvedCashLiabilities,
            'pending_transactions' => $pendingTransactions,
        ];
    }
}
