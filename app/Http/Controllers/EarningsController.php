<?php

namespace App\Http\Controllers;

use App\Models\CodRemittance;
use App\Models\FinancialTransaction;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Settlement;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class EarningsController extends Controller
{
    public function restaurant(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.restaurants.earnings.index');
        }

        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $branchIds = $profile->branches()->pluck('id');

        $query = Order::query()
            ->whereIn('restaurant_branch_id', $branchIds)
            ->where('order_status', 'completed');

        $grossSales = (float) (clone $query)->sum('subtotal');
        $commission = (float) (clone $query)->sum('commission_amount');
        $taxCollected = (float) (clone $query)->sum('tax_amount');
        $discounts = (float) (clone $query)->sum('discount_amount');

        $postedEarnings = (float) FinancialTransaction::query()
            ->where('restaurant_profile_id', $profile->id)
            ->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->sum('amount');

        $settledIds = DB::table('settlement_transactions')
            ->join('settlements', 'settlements.id', '=', 'settlement_transactions.settlement_id')
            ->where('settlements.settlement_type', 'restaurant_payout')
            ->where('settlements.restaurant_profile_id', $profile->id)
            ->where('settlements.status', 'processed')
            ->pluck('settlement_transactions.financial_transaction_id');

        $settledPayout = (float) FinancialTransaction::query()
            ->whereIn('id', $settledIds)
            ->sum('amount');

        $recentTransactions = FinancialTransaction::query()
            ->where('restaurant_profile_id', $profile->id)
            ->whereIn('transaction_type', [
                FinancialTransaction::TYPE_RESTAURANT_EARNING,
                FinancialTransaction::TYPE_COMMISSION,
                FinancialTransaction::TYPE_SETTLEMENT_PAYOUT,
                FinancialTransaction::TYPE_SUBSCRIPTION_FEE,
            ])
            ->latest('id')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => [
                'completed_orders' => (clone $query)->count(),
                'gross_sales' => round($grossSales, 2),
                'platform_commission' => round($commission, 2),
                'net_earnings' => round($grossSales - $commission, 2),
                'tax_collected' => round($taxCollected, 2),
                'discounts' => round($discounts, 2),
                'posted_ledger_earnings' => round($postedEarnings, 2),
                'settled_payout' => round($settledPayout, 2),
                'pending_payout' => round(max(0, $postedEarnings - $settledPayout), 2),
                'recent_transactions' => $recentTransactions,
            ],
        ]);
    }

    public function deliveryPartner(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.delivery.earnings.index');
        }

        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $query = $profile->deliveries()->where('status', 'delivered');

        $postedEarnings = (float) FinancialTransaction::query()
            ->where('rider_id', $request->user()->id)
            ->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)
            ->where('status', FinancialTransaction::STATUS_POSTED)
            ->sum('amount');

        $settledIds = DB::table('settlement_transactions')
            ->join('settlements', 'settlements.id', '=', 'settlement_transactions.settlement_id')
            ->where('settlements.settlement_type', 'biker_payout')
            ->where('settlements.delivery_partner_id', $profile->id)
            ->where('settlements.status', 'processed')
            ->pluck('settlement_transactions.financial_transaction_id');

        $settledPayout = (float) FinancialTransaction::query()
            ->whereIn('id', $settledIds)
            ->sum('amount');

        $pendingCodRemittance = (float) CodRemittance::query()
            ->where('delivery_partner_id', $profile->id)
            ->whereIn('status', [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED])
            ->sum('amount_collected');

        $weekStart = CarbonImmutable::now('Asia/Yangon')->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6)->endOfDay();
        $weekEarnings = (float) FinancialTransaction::query()->where('rider_id', $request->user()->id)
            ->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereBetween('posted_at', [$weekStart->utc(), min($weekEnd, CarbonImmutable::now('Asia/Yangon'))->utc()])->sum('amount');
        $unsettledBalance = (float) FinancialTransaction::query()->where('rider_id', $request->user()->id)
            ->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)->where('status', FinancialTransaction::STATUS_POSTED)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('settlement_transactions')->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id'))->sum('amount');
        $latestPayout = Settlement::query()->where('delivery_partner_id', $profile->id)->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)->where('status', Settlement::STATUS_PROCESSED)->latest('processed_at')->first();

        return response()->json([
            'data' => [
                'completed_deliveries' => (clone $query)->count(),
                'total_earnings' => round((float) (clone $query)->sum('delivery_earning'), 2),
                'total_distance_km' => round((float) (clone $query)->sum('distance_km'), 2),
                'cash_collected' => round((float) (clone $query)->sum('cash_collected'), 2),
                'posted_ledger_earnings' => round($postedEarnings, 2),
                'settled_payout' => round($settledPayout, 2),
                'pending_payout' => round(max(0, $postedEarnings - $settledPayout), 2),
                'pending_cod_remittance' => round($pendingCodRemittance, 2),
                'week_earnings' => round($weekEarnings, 2),
                'week_start' => $weekStart->toIso8601String(),
                'week_end' => $weekEnd->toIso8601String(),
                'next_settlement_at' => $weekStart->addWeek()->toIso8601String(),
                'unsettled_balance' => round(max(0, $unsettledBalance), 2),
                'latest_payout' => $latestPayout,
            ],
        ]);
    }
}
