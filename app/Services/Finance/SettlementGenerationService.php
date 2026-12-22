<?php

namespace App\Services\Finance;

use App\Models\CodRemittance;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\Settlement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettlementGenerationService
{
    /**
     * Generate weekly pending settlements for restaurants with unsettled posted earnings.
     *
     * @return Collection<int, Settlement>
     */
    public function generateWeeklyRestaurantSettlements(
        ?CarbonImmutable $periodStart = null,
        ?CarbonImmutable $periodEnd = null
    ): Collection {
        $start = $periodStart ?? CarbonImmutable::now()->subWeek()->startOfWeek();
        $end = $periodEnd ?? CarbonImmutable::now()->subWeek()->endOfWeek();

        return DB::transaction(function () use ($start, $end): Collection {
            $unsettled = FinancialTransaction::query()
                ->whereIn('transaction_type', [
                    FinancialTransaction::TYPE_RESTAURANT_EARNING,
                    FinancialTransaction::TYPE_ADJUSTMENT,
                ])
                ->where('status', FinancialTransaction::STATUS_POSTED)
                ->whereNotNull('restaurant_profile_id')
                ->where('posted_at', '<=', $end)
                ->where(function ($query) use ($start, $end) {
                    // Include earnings in the window plus any prior unsettled negative adjustments (refund clawbacks)
                    $query->whereBetween('posted_at', [$start, $end])
                        ->orWhere(function ($adj) use ($start) {
                            $adj->where('transaction_type', FinancialTransaction::TYPE_ADJUSTMENT)
                                ->where('amount', '<', 0)
                                ->where('posted_at', '<', $start);
                        });
                })
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('settlement_transactions')
                        ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
                })
                ->lockForUpdate()
                ->get();

            $created = collect();

            foreach ($unsettled->groupBy('restaurant_profile_id') as $restaurantProfileId => $txs) {
                $amount = round((float) $txs->sum('amount'), 2);
                if ($amount <= 0) {
                    continue;
                }

                $settlement = Settlement::create([
                    'restaurant_profile_id' => (int) $restaurantProfileId,
                    'settlement_type' => Settlement::TYPE_RESTAURANT_PAYOUT,
                    'amount' => $amount,
                    'status' => Settlement::STATUS_PENDING,
                    'reference' => 'STL-WK-'.$start->format('Ymd').'-'.Str::upper(Str::random(5)),
                    'period_start' => $start,
                    'period_end' => $end,
                ]);

                $settlement->transactions()->syncWithoutDetaching($txs->pluck('id')->all());
                $created->push($settlement->load('transactions'));
            }

            return $created;
        });
    }

    /**
     * Generate monthly pending payouts for delivery partners with unsettled posted earnings.
     *
     * @return Collection<int, Settlement>
     */
    public function generateMonthlyRiderPayouts(
        ?CarbonImmutable $periodStart = null,
        ?CarbonImmutable $periodEnd = null
    ): Collection {
        $start = $periodStart ?? CarbonImmutable::now()->subMonthNoOverflow()->startOfMonth();
        $end = $periodEnd ?? $start->endOfMonth();

        return DB::transaction(function () use ($start, $end): Collection {
            $unsettled = FinancialTransaction::query()
                ->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)
                ->where('status', FinancialTransaction::STATUS_POSTED)
                ->whereNotNull('rider_id')
                ->whereBetween('posted_at', [$start, $end])
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('settlement_transactions')
                        ->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id');
                })
                ->lockForUpdate()
                ->get();

            $created = collect();

            foreach ($unsettled->groupBy('rider_id') as $riderUserId => $txs) {
                $partner = DeliveryPartnerProfile::query()->where('user_id', (int) $riderUserId)->first();
                if ($partner === null) {
                    continue;
                }

                if (config('delivery.require_cod_remittance_before_payout', true)) {
                    $hasUnremittedCod = CodRemittance::query()
                        ->where('delivery_partner_id', $partner->id)
                        ->whereIn('status', [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED, CodRemittance::STATUS_DISPUTED])
                        ->exists();

                    if ($hasUnremittedCod) {
                        continue;
                    }
                }

                $amount = round((float) $txs->sum('amount'), 2);
                if ($amount <= 0) {
                    continue;
                }

                $settlement = Settlement::create([
                    'delivery_partner_id' => $partner->id,
                    'settlement_type' => Settlement::TYPE_BIKER_PAYOUT,
                    'amount' => $amount,
                    'status' => Settlement::STATUS_PENDING,
                    'reference' => 'STL-MO-'.$start->format('Ym').'-'.Str::upper(Str::random(5)),
                    'period_start' => $start,
                    'period_end' => $end,
                ]);

                $settlement->transactions()->syncWithoutDetaching($txs->pluck('id')->all());
                $created->push($settlement->load('transactions'));
            }

            return $created;
        });
    }

    /** Generate the previous completed Monday-to-Sunday Yangon payout week. */
    public function generateWeeklyRiderPayouts(?CarbonImmutable $periodStart = null, ?CarbonImmutable $periodEnd = null): Collection
    {
        $tz = 'Asia/Yangon';
        $start = ($periodStart ?? CarbonImmutable::now($tz)->subWeek()->startOfWeek(CarbonImmutable::MONDAY))->setTimezone($tz)->startOfDay();
        $end = ($periodEnd ?? $start->addDays(6))->setTimezone($tz)->endOfDay();
        $startUtc = $start->utc();
        $endUtc = $end->utc();
        return DB::transaction(function () use ($start, $end, $startUtc, $endUtc): Collection {
            $unsettled = FinancialTransaction::query()->where('transaction_type', FinancialTransaction::TYPE_RIDER_EARNING)
                ->where('status', FinancialTransaction::STATUS_POSTED)->whereNotNull('rider_id')
                ->whereBetween('posted_at', [$startUtc, $endUtc])
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('settlement_transactions')->whereColumn('settlement_transactions.financial_transaction_id', 'financial_transactions.id'))
                ->lockForUpdate()->get();
            $created = collect();
            foreach ($unsettled->groupBy('rider_id') as $riderUserId => $txs) {
                $partner = DeliveryPartnerProfile::query()->where('user_id', (int) $riderUserId)->first();
                if (! $partner) continue;
                if (config('delivery.require_cod_remittance_before_payout', true) && CodRemittance::query()->where('delivery_partner_id', $partner->id)->whereIn('status', [CodRemittance::STATUS_PENDING, CodRemittance::STATUS_SUBMITTED, CodRemittance::STATUS_DISPUTED])->exists()) continue;
                $amount = round((float) $txs->sum('amount'), 2);
                if ($amount <= 0) continue;
                $settlement = Settlement::create(['delivery_partner_id' => $partner->id, 'settlement_type' => Settlement::TYPE_BIKER_PAYOUT, 'amount' => $amount, 'status' => Settlement::STATUS_PENDING, 'reference' => 'STL-WK-'.$start->format('Ymd').'-'.Str::upper(Str::random(5)), 'period_start' => $startUtc, 'period_end' => $endUtc]);
                $settlement->transactions()->syncWithoutDetaching($txs->pluck('id')->all());
                $created->push($settlement->load('transactions'));
            }
            return $created;
        });
    }
}
