<?php

namespace App\Services\Finance;

use App\Models\CodRemittance;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class SettlementCalculationService
{
    /**
     * Compute authoritative, decimal-safe restaurant payable breakdown from posted unsettled ledger rows.
     *
     * @return array{
     *     transactions: Collection<int, FinancialTransaction>,
     *     gross_amount: string,
     *     deductions_amount: string,
     *     adjustments_amount: string,
     *     net_payable: string,
     *     transaction_count: int
     * }
     */
    public function calculateForRestaurant(
        RestaurantProfile $restaurant,
        ?CarbonInterface $periodEnd = null,
        bool $lockForUpdate = false
    ): array {
        $query = FinancialTransaction::query()
            ->where('restaurant_profile_id', $restaurant->id)
            ->whereIn('transaction_type', [
                FinancialTransaction::TYPE_RESTAURANT_EARNING,
                FinancialTransaction::TYPE_ADJUSTMENT,
            ])
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('settlement_transactions')
                    ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
            });

        if ($periodEnd !== null) {
            $query->where('posted_at', '<=', $periodEnd);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $txs = $query->orderBy('posted_at')->orderBy('id')->get();

        return $this->summarizeTransactions($txs, FinancialTransaction::TYPE_RESTAURANT_EARNING);
    }

    /**
     * Compute authoritative, decimal-safe biker payable breakdown from posted unsettled ledger rows.
     *
     * @return array{
     *     transactions: Collection<int, FinancialTransaction>,
     *     gross_amount: string,
     *     deductions_amount: string,
     *     adjustments_amount: string,
     *     net_payable: string,
     *     cod_blocked: bool,
     *     unremitted_cod_amount: string,
     *     transaction_count: int
     * }
     */
    public function calculateForBiker(
        DeliveryPartnerProfile $partner,
        ?CarbonInterface $periodEnd = null,
        bool $lockForUpdate = false
    ): array {
        $query = FinancialTransaction::query()
            ->where('rider_id', $partner->user_id)
            ->whereIn('transaction_type', [
                FinancialTransaction::TYPE_RIDER_EARNING,
                FinancialTransaction::TYPE_ADJUSTMENT,
            ])
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('settlement_transactions')
                    ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
            });

        if ($periodEnd !== null) {
            $query->where('posted_at', '<=', $periodEnd);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $txs = $query->orderBy('posted_at')->orderBy('id')->get();
        $summary = $this->summarizeTransactions($txs, FinancialTransaction::TYPE_RIDER_EARNING);

        $unremittedCod = (float) CodRemittance::query()
            ->where('delivery_partner_id', $partner->id)
            ->whereIn('status', [
                CodRemittance::STATUS_PENDING,
                CodRemittance::STATUS_SUBMITTED,
                CodRemittance::STATUS_DISPUTED,
            ])
            ->selectRaw('COALESCE(SUM(amount_collected - amount_remitted), 0) as outstanding')
            ->value('outstanding');

        $codBlocked = config('delivery.require_cod_remittance_before_payout', true) && (float) $unremittedCod > 0;

        return array_merge($summary, [
            'cod_blocked' => $codBlocked,
            'unremitted_cod_amount' => number_format((float) $unremittedCod, 2, '.', ''),
        ]);
    }

    /**
     * @param  Collection<int, FinancialTransaction>  $txs
     * @return array{
     *     transactions: Collection<int, FinancialTransaction>,
     *     gross_amount: string,
     *     deductions_amount: string,
     *     adjustments_amount: string,
     *     net_payable: string,
     *     transaction_count: int
     * }
     */
    private function summarizeTransactions(Collection $txs, string $earningType): array
    {
        $grossCents = 0;
        $deductionsCents = 0;
        $adjustmentsCents = 0;

        foreach ($txs as $tx) {
            $cents = (int) round(((float) $tx->amount) * 100);

            if ($tx->transaction_type === $earningType) {
                $grossCents += $cents;
            } elseif ($cents < 0) {
                $deductionsCents += abs($cents);
            } else {
                $adjustmentsCents += $cents;
            }
        }

        $netCents = $grossCents + $adjustmentsCents - $deductionsCents;

        return [
            'transactions' => $txs,
            'gross_amount' => number_format($grossCents / 100, 2, '.', ''),
            'deductions_amount' => number_format($deductionsCents / 100, 2, '.', ''),
            'adjustments_amount' => number_format($adjustmentsCents / 100, 2, '.', ''),
            'net_payable' => number_format($netCents / 100, 2, '.', ''),
            'transaction_count' => $txs->count(),
        ];
    }
}
