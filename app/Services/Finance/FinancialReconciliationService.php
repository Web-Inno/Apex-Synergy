<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\OrderTaxDetail;
use App\Models\TaxLiability;
use App\Models\TaxRemittance;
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
}
