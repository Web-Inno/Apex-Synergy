<?php

namespace App\Services\Finance;

use App\Models\FinancialTransaction;
use App\Models\Settlement;
use Illuminate\Support\Facades\DB;

class SettlementReconciliationService
{
    /**
     * Audit ledger-to-settlement integrity and return concrete discrepancies.
     *
     * @return array<string, mixed>
     */
    public function audit(): array
    {
        $duplicateAssignments = DB::table('settlement_transactions')
            ->select('financial_transaction_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('financial_transaction_id')
            ->having('cnt', '>', 1)
            ->pluck('financial_transaction_id')
            ->all();

        $paidWithoutEvidence = Settlement::query()
            ->whereIn('status', [Settlement::STATUS_PAID, Settlement::STATUS_PROCESSED])
            ->where(function ($q) {
                $q->whereNull('external_transaction_reference')
                    ->orWhere('external_transaction_reference', '');
            })
            ->pluck('reference')
            ->all();

        $amountMismatches = [];
        $settlements = Settlement::query()->with('transactions')->get();
        foreach ($settlements as $settlement) {
            if ($settlement->transactions->isEmpty()) {
                continue;
            }
            $txSum = round((float) $settlement->transactions->sum('amount'), 2);
            $stlAmount = round((float) ($settlement->net_payable > 0 ? $settlement->net_payable : $settlement->amount), 2);
            if (abs($txSum - $stlAmount) > 0.01) {
                $amountMismatches[] = [
                    'settlement_id' => $settlement->id,
                    'reference' => $settlement->reference,
                    'settlement_amount' => $stlAmount,
                    'ledger_sum' => $txSum,
                ];
            }
        }

        $unsettledRestaurantBalance = (float) FinancialTransaction::query()
            ->whereIn('transaction_type', [FinancialTransaction::TYPE_RESTAURANT_EARNING, FinancialTransaction::TYPE_ADJUSTMENT])
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereNotNull('restaurant_profile_id')
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('settlement_transactions')
                    ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
            })
            ->sum('amount');

        $unsettledBikerBalance = (float) FinancialTransaction::query()
            ->whereIn('transaction_type', [FinancialTransaction::TYPE_RIDER_EARNING, FinancialTransaction::TYPE_ADJUSTMENT])
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereNotNull('rider_id')
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('settlement_transactions')
                    ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
            })
            ->sum('amount');

        return [
            'is_balanced' => $duplicateAssignments === [] && $amountMismatches === [],
            'duplicate_transaction_ids' => $duplicateAssignments,
            'paid_without_external_reference' => $paidWithoutEvidence,
            'amount_mismatches' => $amountMismatches,
            'unsettled_restaurant_balance' => round($unsettledRestaurantBalance, 2),
            'unsettled_biker_balance' => round($unsettledBikerBalance, 2),
        ];
    }
}
