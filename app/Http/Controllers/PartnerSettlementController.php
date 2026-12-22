<?php

namespace App\Http\Controllers;

use App\Models\DeliveryPartnerProfile;
use App\Models\PayoutAccount;
use App\Models\RestaurantProfile;
use App\Models\Settlement;
use App\Models\SettlementSetting;
use App\Services\AuditLogService;
use App\Services\Finance\SettlementCalculationService;
use App\Services\Finance\SettlementPolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class PartnerSettlementController extends Controller
{
    public function restaurant(
        Request $request,
        SettlementPolicyService $policy,
        SettlementCalculationService $calc
    ): JsonResponse {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $pref = $policy->getOrCreatePreference(SettlementSetting::RECIPIENT_RESTAURANT, $profile->id);
        $activeFreq = $pref->effectiveFrequencyAt();
        $setting = $policy->getSetting(SettlementSetting::RECIPIENT_RESTAURANT, $activeFreq);
        $balance = $calc->calculateForRestaurant($profile);
        $nextCycle = $policy->nextCycleWindow($activeFreq, $setting->timezone, $setting->cutoff_time);

        $settlements = Settlement::query()
            ->where('restaurant_profile_id', $profile->id)
            ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
            ->latest('id')
            ->paginate(20);

        $preferredAccount = PayoutAccount::query()
            ->with('paymentMethod')
            ->where('owner_type', RestaurantProfile::class)
            ->where('owner_id', $profile->id)
            ->where('verification_status', PayoutAccount::STATUS_APPROVED)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        return response()->json([
            'data' => $settlements,
            'overview' => [
                'available_balance' => (float) $balance['net_payable'],
                'gross_earnings' => (float) $balance['gross_amount'],
                'deductions' => (float) $balance['deductions_amount'],
                'adjustments' => (float) $balance['adjustments_amount'],
                'pending_settlement_amount' => (float) Settlement::query()
                    ->where('restaurant_profile_id', $profile->id)
                    ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
                    ->whereIn('status', [Settlement::STATUS_DRAFT, Settlement::STATUS_PENDING_APPROVAL, Settlement::STATUS_PENDING, Settlement::STATUS_APPROVED, Settlement::STATUS_PROCESSING])
                    ->sum('amount'),
                'total_paid_amount' => (float) Settlement::query()
                    ->where('restaurant_profile_id', $profile->id)
                    ->where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)
                    ->whereIn('status', [Settlement::STATUS_PAID, Settlement::STATUS_PROCESSED])
                    ->sum('amount'),
                'minimum_payout_amount' => (float) $setting->minimum_amount,
                'below_minimum' => (float) $balance['net_payable'] < (float) $setting->minimum_amount,
                'current_frequency' => $activeFreq,
                'pending_frequency' => $pref->pending_frequency,
                'effective_from' => $pref->effective_from?->toIso8601String(),
                'next_cycle_start' => $nextCycle['start']->toIso8601String(),
                'allowed_frequencies' => SettlementSetting::query()
                    ->where('recipient_type', SettlementSetting::RECIPIENT_RESTAURANT)
                    ->where('is_enabled', true)
                    ->pluck('frequency')
                    ->values(),
                'preferred_account' => $preferredAccount ? [
                    'id' => $preferredAccount->id,
                    'provider_name' => $preferredAccount->paymentMethod?->name,
                    'account_holder_name' => $preferredAccount->account_holder_name,
                    'masked_number' => $preferredAccount->maskedReceivingPhone() ?? $preferredAccount->maskedBankAccountNumber(),
                ] : null,
            ],
        ]);
    }

    public function updateRestaurantPreference(
        Request $request,
        SettlementPolicyService $policy,
        AuditLogService $audit
    ): JsonResponse {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $validated = $request->validate([
            'frequency' => ['required', 'string', Rule::in(SettlementSetting::RESTAURANT_FREQUENCIES)],
        ]);

        try {
            $pref = $policy->updatePreference(
                SettlementSetting::RECIPIENT_RESTAURANT,
                $profile->id,
                $validated['frequency'],
                $request->user()
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $audit->record($request, 'settlement.preference.updated', 'settlements', $profile, null, [
            'frequency' => $validated['frequency'],
            'effective_from' => $pref->effective_from?->toIso8601String(),
        ]);

        return response()->json(['data' => $pref]);
    }

    public function deliveryPartner(
        Request $request,
        SettlementPolicyService $policy,
        SettlementCalculationService $calc
    ): JsonResponse {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        $pref = $policy->getOrCreatePreference(SettlementSetting::RECIPIENT_BIKER, $profile->id);
        $activeFreq = $pref->effectiveFrequencyAt();
        $setting = $policy->getSetting(SettlementSetting::RECIPIENT_BIKER, $activeFreq);
        $balance = $calc->calculateForBiker($profile);
        $nextCycle = $policy->nextCycleWindow($activeFreq, $setting->timezone, $setting->cutoff_time);

        $settlements = Settlement::query()
            ->where('delivery_partner_id', $profile->id)
            ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
            ->latest('id')
            ->paginate(20);

        $preferredAccount = PayoutAccount::query()
            ->with('paymentMethod')
            ->where('owner_type', DeliveryPartnerProfile::class)
            ->where('owner_id', $profile->id)
            ->where('verification_status', PayoutAccount::STATUS_APPROVED)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        return response()->json([
            'data' => $settlements,
            'overview' => [
                'available_balance' => (float) $balance['net_payable'],
                'gross_earnings' => (float) $balance['gross_amount'],
                'deductions' => (float) $balance['deductions_amount'],
                'adjustments' => (float) $balance['adjustments_amount'],
                'cod_blocked' => $balance['cod_blocked'],
                'unremitted_cod_amount' => (float) $balance['unremitted_cod_amount'],
                'pending_settlement_amount' => (float) Settlement::query()
                    ->where('delivery_partner_id', $profile->id)
                    ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
                    ->whereIn('status', [Settlement::STATUS_DRAFT, Settlement::STATUS_PENDING_APPROVAL, Settlement::STATUS_PENDING, Settlement::STATUS_APPROVED, Settlement::STATUS_PROCESSING])
                    ->sum('amount'),
                'total_paid_amount' => (float) Settlement::query()
                    ->where('delivery_partner_id', $profile->id)
                    ->where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)
                    ->whereIn('status', [Settlement::STATUS_PAID, Settlement::STATUS_PROCESSED])
                    ->sum('amount'),
                'minimum_payout_amount' => (float) $setting->minimum_amount,
                'below_minimum' => (float) $balance['net_payable'] < (float) $setting->minimum_amount,
                'current_frequency' => $activeFreq,
                'pending_frequency' => $pref->pending_frequency,
                'effective_from' => $pref->effective_from?->toIso8601String(),
                'next_cycle_start' => $nextCycle['start']->toIso8601String(),
                'allowed_frequencies' => SettlementSetting::query()
                    ->where('recipient_type', SettlementSetting::RECIPIENT_BIKER)
                    ->where('is_enabled', true)
                    ->pluck('frequency')
                    ->values(),
                'preferred_account' => $preferredAccount ? [
                    'id' => $preferredAccount->id,
                    'provider_name' => $preferredAccount->paymentMethod?->name,
                    'account_holder_name' => $preferredAccount->account_holder_name,
                    'masked_number' => $preferredAccount->maskedReceivingPhone() ?? $preferredAccount->maskedBankAccountNumber(),
                ] : null,
            ],
        ]);
    }

    public function updateDeliveryPartnerPreference(
        Request $request,
        SettlementPolicyService $policy,
        AuditLogService $audit
    ): JsonResponse {
        $profile = $request->user()?->deliveryPartnerProfile;
        abort_if(! $profile, 404, 'Delivery partner profile not found.');

        // Bikers can only choose weekly or monthly; daily is strictly disallowed.
        $validated = $request->validate([
            'frequency' => ['required', 'string', Rule::in(SettlementSetting::BIKER_FREQUENCIES)],
        ]);

        try {
            $pref = $policy->updatePreference(
                SettlementSetting::RECIPIENT_BIKER,
                $profile->id,
                $validated['frequency'],
                $request->user()
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $audit->record($request, 'settlement.preference.updated', 'settlements', $profile, null, [
            'frequency' => $validated['frequency'],
            'effective_from' => $pref->effective_from?->toIso8601String(),
        ]);

        return response()->json(['data' => $pref]);
    }
}
