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
        $restaurantSettlementQuery = Settlement::query()
            ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
            ->where('status', Settlement::STATUS_PROCESSED);
        $riderSettlementQuery = Settlement::query()
            ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
            ->where('status', Settlement::STATUS_PROCESSED);

        if ($from !== null && $to !== null) {
            $txQuery->whereBetween('posted_at', [$from, $to]);
            $orderQuery->whereBetween('completed_at', [$from, $to]);
            $restaurantSettlementQuery->whereBetween('processed_at', [$from, $to]);
            $riderSettlementQuery->whereBetween('processed_at', [$from, $to]);
        }

        $totalsByType = $txQuery
            ->selectRaw('transaction_type, SUM(amount) as total')
            ->groupBy('transaction_type')
            ->pluck('total', 'transaction_type')
            ->map(fn ($value) => (float) $value)
            ->all();

        $sumType = static fn (string $type): float => round($totalsByType[$type] ?? 0.0, 2);

        $orderPaymentsCollected = $sumType(FinancialTransaction::TYPE_ORDER_PAYMENT);
        $codCollections = $sumType(FinancialTransaction::TYPE_COD_COLLECTION);
        $codRemittances = $sumType(FinancialTransaction::TYPE_COD_REMITTANCE);
        $deliveryFeeInflow = $sumType(FinancialTransaction::TYPE_DELIVERY_FEE);

        $commissionRevenue = $sumType(FinancialTransaction::TYPE_COMMISSION);
        $subscriptionRevenue = $sumType(FinancialTransaction::TYPE_SUBSCRIPTION_FEE);
        $deliveryMarginNet = $sumType(FinancialTransaction::TYPE_DELIVERY_MARGIN);
        $advertisementRevenue = $sumType(FinancialTransaction::TYPE_ADVERTISEMENT_FEE);
        $sponsorshipRevenue = $sumType(FinancialTransaction::TYPE_SPONSORSHIP_FEE);
        $partnershipRevenue = $sumType(FinancialTransaction::TYPE_PARTNERSHIP_FEE);
        $growthRevenue = round($advertisementRevenue + $sponsorshipRevenue + $partnershipRevenue, 2);

        $taxCollected = $sumType(FinancialTransaction::TYPE_TAX_COLLECTED);
        $taxRemitted = $sumType(FinancialTransaction::TYPE_TAX_REMITTANCE);
        $taxRefunded = $sumType(FinancialTransaction::TYPE_TAX_REFUND);
        $netTaxPayable = round(max(0, $taxCollected - $taxRemitted - $taxRefunded), 2);

        $totalRefunds = $sumType(FinancialTransaction::TYPE_REFUND);
        $platformDiscountExpense = $sumType(FinancialTransaction::TYPE_PLATFORM_DISCOUNT_EXPENSE);
        $sponsorDiscountSubsidy = $sumType(FinancialTransaction::TYPE_SPONSOR_DISCOUNT_SUBSIDY);
        $payoutsProcessed = $sumType(FinancialTransaction::TYPE_SETTLEMENT_PAYOUT);

        $restaurantEarned = $sumType(FinancialTransaction::TYPE_RESTAURANT_EARNING);
        $riderEarned = $sumType(FinancialTransaction::TYPE_RIDER_EARNING);

        $restaurantSettled = (float) $restaurantSettlementQuery->sum('amount');
        $riderSettled = (float) $riderSettlementQuery->sum('amount');

        $codCashHeldPending = (float) CodRemittance::query()
            ->whereIn('status', [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED])
            ->sum('amount_collected');

        $grossPlatformRevenue = round(
            $commissionRevenue + $subscriptionRevenue + $deliveryMarginNet + $growthRevenue,
            2
        );
        $netPlatformRevenue = round(
            $grossPlatformRevenue - $totalRefunds - $platformDiscountExpense,
            2
        );
        $grossOrderValue = round((float) $orderQuery->sum('total_amount'), 2);

        return [
            'gross_order_value' => $grossOrderValue,
            'completed_orders_count' => (int) $orderQuery->count(),
            'commission_revenue' => $commissionRevenue,
            'subscription_revenue' => $subscriptionRevenue,
            'delivery_margin_net' => $deliveryMarginNet,
            'advertisement_revenue' => $advertisementRevenue,
            'sponsorship_revenue' => $sponsorshipRevenue,
            'partnership_revenue' => $partnershipRevenue,
            'growth_revenue' => $growthRevenue,
            'gross_platform_revenue' => $grossPlatformRevenue,
            'platform_discount_expense' => $platformDiscountExpense,
            'total_refunds' => $totalRefunds,
            'net_platform_revenue' => $netPlatformRevenue,
            'tax_collected' => $taxCollected,
            'tax_remitted' => $taxRemitted,
            'tax_refunded' => $taxRefunded,
            'net_tax_payable' => $netTaxPayable,
            'payouts_processed' => $payoutsProcessed,
            'restaurant_payables_pending' => round(max(0, $restaurantEarned - $restaurantSettled), 2),
            'rider_payables_pending' => round(max(0, $riderEarned - $riderSettled), 2),
            'cod_cash_held_pending' => round($codCashHeldPending, 2),
            'income_breakdown' => [
                'platform_revenue' => [
                    'commission' => $commissionRevenue,
                    'subscription' => $subscriptionRevenue,
                    'delivery_margin' => $deliveryMarginNet,
                    'advertisement' => $advertisementRevenue,
                    'sponsorship' => $sponsorshipRevenue,
                    'partnership' => $partnershipRevenue,
                    'growth_total' => $growthRevenue,
                    'gross_total' => $grossPlatformRevenue,
                ],
                'contra_revenue' => [
                    'refunds' => $totalRefunds,
                    'platform_discount_expense' => $platformDiscountExpense,
                    'sponsor_discount_subsidy' => $sponsorDiscountSubsidy,
                    'net_platform_revenue' => $netPlatformRevenue,
                ],
                'order_cashflow' => [
                    'gross_order_value' => $grossOrderValue,
                    'order_payments_collected' => $orderPaymentsCollected,
                    'cod_collections' => $codCollections,
                    'cod_remittances' => $codRemittances,
                    'delivery_fee_inflow' => $deliveryFeeInflow,
                ],
                'tax_summary' => [
                    'tax_collected' => $taxCollected,
                    'tax_remitted' => $taxRemitted,
                    'tax_refunded' => $taxRefunded,
                    'net_tax_payable' => $netTaxPayable,
                ],
                'categories' => [
                    [
                        'key' => FinancialTransaction::CATEGORY_COMMISSION,
                        'label' => 'Commission Income',
                        'amount' => $commissionRevenue,
                        'nature' => 'revenue',
                        'description' => 'Platform commission earned on completed orders',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_SUBSCRIPTION,
                        'label' => 'Subscription Income',
                        'amount' => $subscriptionRevenue,
                        'nature' => 'revenue',
                        'description' => 'Paid restaurant subscription plans',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_DELIVERY,
                        'label' => 'Delivery Margin Income',
                        'amount' => $deliveryMarginNet,
                        'nature' => 'revenue',
                        'description' => 'Net delivery margin after rider earnings',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_GROWTH,
                        'label' => 'Growth & Ads Income',
                        'amount' => $growthRevenue,
                        'nature' => 'revenue',
                        'description' => 'Advertisement, sponsorship, and partnership fees',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_ORDER,
                        'label' => 'Order Cashflow (Gross)',
                        'amount' => $grossOrderValue,
                        'nature' => 'cashflow',
                        'description' => 'Gross customer order value (includes partner shares & tax)',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_TAX,
                        'label' => 'Tax Collected (Pass-Through)',
                        'amount' => $taxCollected,
                        'nature' => 'tax',
                        'description' => 'Collected taxes held as tax liability, excluded from revenue',
                    ],
                    [
                        'key' => FinancialTransaction::CATEGORY_CONTRA_REVENUE,
                        'label' => 'Refunds & Platform Discounts',
                        'amount' => round($totalRefunds + $platformDiscountExpense, 2),
                        'nature' => 'contra_revenue',
                        'description' => 'Refunds and platform-funded voucher discounts',
                    ],
                ],
            ],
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
