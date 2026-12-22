<?php

namespace App\Services\Finance;

use App\Models\DeliveryPartnerProfile;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Models\Settlement;
use App\Models\SettlementSetting;
use App\Notifications\SettlementStatusNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettlementCycleService
{
    public function __construct(
        private readonly SettlementPolicyService $policy,
        private readonly SettlementCalculationService $calculator,
    ) {}

    /**
     * Generate settlements for all eligible restaurants on the given frequency.
     *
     * @return Collection<int, Settlement>
     */
    public function generateRestaurantCycle(
        string $frequency,
        ?CarbonImmutable $periodStart = null,
        ?CarbonImmutable $periodEnd = null,
        ?string $cycleKey = null,
        ?int $actorId = null
    ): Collection {
        $setting = $this->policy->getSetting(SettlementSetting::RECIPIENT_RESTAURANT, $frequency);
        if (! $setting->is_enabled) {
            return collect();
        }

        $window = ($periodStart && $periodEnd)
            ? ['cycle_key' => $cycleKey ?? $periodStart->format('Ymd').'-'.$periodEnd->format('Ymd'), 'start' => $periodStart, 'end' => $periodEnd]
            : $this->policy->previousCompletedCycleWindow($frequency, $setting->timezone);

        $restaurants = RestaurantProfile::query()->with('user')->get();
        $created = collect();

        foreach ($restaurants as $restaurant) {
            $pref = $this->policy->getOrCreatePreference(SettlementSetting::RECIPIENT_RESTAURANT, $restaurant->id);
            $effectiveFreq = $pref->effectiveFrequencyAt($window['end']);
            if ($effectiveFreq !== $frequency) {
                continue;
            }

            if ($pref->pending_frequency !== null && $pref->effective_from !== null && $window['end']->gte($pref->effective_from)) {
                $pref->forceFill(['frequency' => $pref->pending_frequency, 'pending_frequency' => null, 'effective_from' => null])->save();
            }

            $settlement = $this->generateForRestaurant($restaurant, $frequency, $window, $setting, $actorId);
            if ($settlement !== null) {
                $created->push($settlement);
            }
        }

        return $created;
    }

    /**
     * Generate settlements for all eligible delivery partners on weekly or monthly frequency.
     *
     * @return Collection<int, Settlement>
     */
    public function generateBikerCycle(
        string $frequency,
        ?CarbonImmutable $periodStart = null,
        ?CarbonImmutable $periodEnd = null,
        ?string $cycleKey = null,
        ?int $actorId = null
    ): Collection {
        $setting = $this->policy->getSetting(SettlementSetting::RECIPIENT_BIKER, $frequency);
        if (! $setting->is_enabled) {
            return collect();
        }

        $window = ($periodStart && $periodEnd)
            ? ['cycle_key' => $cycleKey ?? $periodStart->format('Ymd').'-'.$periodEnd->format('Ymd'), 'start' => $periodStart, 'end' => $periodEnd]
            : $this->policy->previousCompletedCycleWindow($frequency, $setting->timezone);

        $partners = DeliveryPartnerProfile::query()->with('user')->get();
        $created = collect();

        foreach ($partners as $partner) {
            $pref = $this->policy->getOrCreatePreference(SettlementSetting::RECIPIENT_BIKER, $partner->id);
            $effectiveFreq = $pref->effectiveFrequencyAt($window['end']);
            if ($effectiveFreq !== $frequency) {
                continue;
            }

            if ($pref->pending_frequency !== null && $pref->effective_from !== null && $window['end']->gte($pref->effective_from)) {
                $pref->forceFill(['frequency' => $pref->pending_frequency, 'pending_frequency' => null, 'effective_from' => null])->save();
            }

            $settlement = $this->generateForBiker($partner, $frequency, $window, $setting, $actorId);
            if ($settlement !== null) {
                $created->push($settlement);
            }
        }

        return $created;
    }

    /**
     * @param  array{cycle_key: string, start: CarbonImmutable, end: CarbonImmutable}  $window
     */
    public function generateForRestaurant(
        RestaurantProfile $restaurant,
        string $frequency,
        array $window,
        SettlementSetting $setting,
        ?int $actorId = null
    ): ?Settlement {
        return DB::transaction(function () use ($restaurant, $frequency, $window, $setting, $actorId): ?Settlement {
            $exists = Settlement::query()
                ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
                ->where('restaurant_profile_id', $restaurant->id)
                ->where('frequency', $frequency)
                ->where('cycle_key', $window['cycle_key'])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return null;
            }

            $calc = $this->calculator->calculateForRestaurant($restaurant, $window['end'], true);
            $net = (float) $calc['net_payable'];
            if ($calc['transaction_count'] === 0 || $net <= 0) {
                return null;
            }

            if ($net < (float) $setting->minimum_amount) {
                return null;
            }

            $defaultAccount = PayoutAccount::query()
                ->with('paymentMethod')
                ->where('owner_type', RestaurantProfile::class)
                ->where('owner_id', $restaurant->id)
                ->where('verification_status', PayoutAccount::STATUS_APPROVED)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();

            $initialStatus = $setting->requires_approval ? Settlement::STATUS_PENDING_APPROVAL : Settlement::STATUS_APPROVED;

            $settlement = Settlement::create([
                'restaurant_profile_id' => $restaurant->id,
                'payout_account_id' => $defaultAccount?->id,
                'payout_account_snapshot' => $defaultAccount?->toSettlementSnapshot(),
                'settlement_type' => Settlement::TYPE_RESTAURANT_PAYOUT,
                'frequency' => $frequency,
                'cycle_key' => $window['cycle_key'],
                'amount' => $net,
                'gross_amount' => $calc['gross_amount'],
                'deductions_amount' => $calc['deductions_amount'],
                'adjustments_amount' => $calc['adjustments_amount'],
                'net_payable' => $calc['net_payable'],
                'currency' => 'MMK',
                'transaction_count' => $calc['transaction_count'],
                'status' => $initialStatus,
                'reference' => 'STL-R-'.strtoupper(substr($frequency, 0, 1)).'-'.Str::upper(Str::random(6)),
                'period_start' => $window['start'],
                'period_end' => $window['end'],
                'generated_by' => $actorId,
                'generated_at' => now(),
                'approved_at' => $initialStatus === Settlement::STATUS_APPROVED ? now() : null,
            ]);

            $settlement->transactions()->syncWithoutDetaching($calc['transactions']->pluck('id')->all());

            $owner = $restaurant->user;
            if ($owner) {
                DB::afterCommit(function () use ($owner, $settlement): void {
                    $owner->notify(new SettlementStatusNotification(
                        $settlement,
                        'Settlement Generated',
                        "Settlement {$settlement->reference} for ".number_format((float) $settlement->net_payable).' MMK has been generated.'
                    ));
                });
            }

            return $settlement->load('transactions');
        });
    }

    /**
     * @param  array{cycle_key: string, start: CarbonImmutable, end: CarbonImmutable}  $window
     */
    public function generateForBiker(
        DeliveryPartnerProfile $partner,
        string $frequency,
        array $window,
        SettlementSetting $setting,
        ?int $actorId = null
    ): ?Settlement {
        return DB::transaction(function () use ($partner, $frequency, $window, $setting, $actorId): ?Settlement {
            $exists = Settlement::query()
                ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
                ->where('delivery_partner_id', $partner->id)
                ->where('frequency', $frequency)
                ->where('cycle_key', $window['cycle_key'])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                return null;
            }

            $calc = $this->calculator->calculateForBiker($partner, $window['end'], true);
            if ($calc['cod_blocked'] || $calc['transaction_count'] === 0) {
                return null;
            }

            $net = (float) $calc['net_payable'];
            if ($net <= 0 || $net < (float) $setting->minimum_amount) {
                return null;
            }

            $defaultAccount = PayoutAccount::query()
                ->with('paymentMethod')
                ->where('owner_type', DeliveryPartnerProfile::class)
                ->where('owner_id', $partner->id)
                ->where('verification_status', PayoutAccount::STATUS_APPROVED)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();

            $initialStatus = $setting->requires_approval ? Settlement::STATUS_PENDING_APPROVAL : Settlement::STATUS_APPROVED;

            $settlement = Settlement::create([
                'delivery_partner_id' => $partner->id,
                'payout_account_id' => $defaultAccount?->id,
                'payout_account_snapshot' => $defaultAccount?->toSettlementSnapshot(),
                'settlement_type' => Settlement::TYPE_BIKER_PAYOUT,
                'frequency' => $frequency,
                'cycle_key' => $window['cycle_key'],
                'amount' => $net,
                'gross_amount' => $calc['gross_amount'],
                'deductions_amount' => $calc['deductions_amount'],
                'adjustments_amount' => $calc['adjustments_amount'],
                'net_payable' => $calc['net_payable'],
                'currency' => 'MMK',
                'transaction_count' => $calc['transaction_count'],
                'status' => $initialStatus,
                'reference' => 'STL-B-'.strtoupper(substr($frequency, 0, 1)).'-'.Str::upper(Str::random(6)),
                'period_start' => $window['start'],
                'period_end' => $window['end'],
                'generated_by' => $actorId,
                'generated_at' => now(),
                'approved_at' => $initialStatus === Settlement::STATUS_APPROVED ? now() : null,
            ]);

            $settlement->transactions()->syncWithoutDetaching($calc['transactions']->pluck('id')->all());

            $riderUser = $partner->user;
            if ($riderUser) {
                DB::afterCommit(function () use ($riderUser, $settlement): void {
                    $riderUser->notify(new SettlementStatusNotification(
                        $settlement,
                        'Rider Settlement Generated',
                        "Settlement {$settlement->reference} for ".number_format((float) $settlement->net_payable).' MMK has been generated.'
                    ));
                });
            }

            return $settlement->load('transactions');
        });
    }
}
