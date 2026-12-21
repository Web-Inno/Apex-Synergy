<?php

namespace App\Services\Finance;

use App\Models\CodRemittance;
use App\Models\FinancialTransaction;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\Settlement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class FinancialReportingService
{
    /**
     * @return array<string, mixed>
     */
    public function platformSummary(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $txQuery = FinancialTransaction::query()->where('status', FinancialTransaction::STATUS_POSTED);
        $orderQuery = Order::query()->where('order_status', 'completed');

        if ($from !== null && $to !== null) {
            $txQuery->whereBetween('posted_at', [$from, $to]);
            $orderQuery->whereBetween('completed_at', [$from, $to]);
        }

        $commissionRevenue = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_COMMISSION)->sum('amount');
        $subscriptionRevenue = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_SUBSCRIPTION_FEE)->sum('amount');
        $deliveryMarginNet = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_DELIVERY_MARGIN)->sum('amount');
        $totalRefunds = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_REFUND)->sum('amount');
        $payoutsProcessed = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_SETTLEMENT_PAYOUT)->sum('amount');

        $restaurantEarned = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)->sum('amount');
        $riderEarned = (float) (clone $txQuery)->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)->sum('amount');

        $restaurantSettled = (float) Settlement::query()
            ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
            ->where('status', Settlement::STATUS_PROCESSED)
            ->sum('amount');

        $riderSettled = (float) Settlement::query()
            ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
            ->where('status', Settlement::STATUS_PROCESSED)
            ->sum('amount');

        $codCashHeldPending = (float) CodRemittance::query()
            ->whereIn('status', [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED])
            ->sum('amount_collected');

        return [
            'gross_order_value' => round((float) $orderQuery->sum('total_amount'), 2),
            'completed_orders_count' => (int) $orderQuery->count(),
            'commission_revenue' => round($commissionRevenue, 2),
            'subscription_revenue' => round($subscriptionRevenue, 2),
            'delivery_margin_net' => round($deliveryMarginNet, 2),
            'total_refunds' => round($totalRefunds, 2),
            'net_platform_revenue' => round($commissionRevenue + $subscriptionRevenue + $deliveryMarginNet - $totalRefunds, 2),
            'payouts_processed' => round($payoutsProcessed, 2),
            'restaurant_payables_pending' => round(max(0, $restaurantEarned - $restaurantSettled), 2),
            'rider_payables_pending' => round(max(0, $riderEarned - $riderSettled), 2),
            'cod_cash_held_pending' => round($codCashHeldPending, 2),
        ];
    }

    /**
     * @return array{accounts: list<array<string, mixed>>, total_debits: float, total_credits: float, is_balanced: bool}
     */
    public function trialBalance(): array
    {
        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->selectRaw('journal_lines.account_code, journal_lines.account_name, SUM(journal_lines.debit) as total_debit, SUM(journal_lines.credit) as total_credit')
            ->groupBy('journal_lines.account_code', 'journal_lines.account_name')
            ->orderBy('journal_lines.account_code')
            ->get();

        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $accounts = [];

        foreach ($rows as $row) {
            $debit = round((float) $row->total_debit, 2);
            $credit = round((float) $row->total_credit, 2);
            $totalDebits += $debit;
            $totalCredits += $credit;

            $accounts[] = [
                'account_code' => $row->account_code,
                'account_name' => $row->account_name,
                'debit' => $debit,
                'credit' => $credit,
                'net_balance' => round($debit - $credit, 2),
            ];
        }

        $totalDebits = round($totalDebits, 2);
        $totalCredits = round($totalCredits, 2);

        return [
            'accounts' => $accounts,
            'total_debits' => $totalDebits,
            'total_credits' => $totalCredits,
            'is_balanced' => abs($totalDebits - $totalCredits) < 0.01,
        ];
    }
}
