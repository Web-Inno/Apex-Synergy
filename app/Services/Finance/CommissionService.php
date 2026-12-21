<?php

namespace App\Services\Finance;

use App\Models\Collaboration;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;

class CommissionService
{
    public const DEFAULT_RATE = 15.00;

    /**
     * Resolve effective commission rate for a restaurant.
     * Precedence:
     * 1. Active Collaboration commission_rate_override
     * 2. Admin-approved restaurant-specific override (commission_rate_override)
     * 3. Active valid subscription plan's commission_rate
     * 4. RestaurantProfile default commission_rate
     * 5. Platform default (15.00%)
     *
     * @return array{rate: float, source: string, subscription_plan_id: int|null, collaboration_id: int|null}
     */
    public function resolveEffectiveRate(
        RestaurantProfile $restaurant,
        ?RestaurantSubscription $activeSubscription = null
    ): array {
        $subscription = $activeSubscription ?? $this->findActiveSubscription($restaurant);
        $planId = $subscription?->subscription_plan_id;

        $activeCollaboration = $this->findActiveCommissionCollaboration($restaurant);
        if ($activeCollaboration !== null && $activeCollaboration->commission_rate_override !== null) {
            return [
                'rate' => round((float) $activeCollaboration->commission_rate_override, 2),
                'source' => 'collaboration_override',
                'subscription_plan_id' => $planId,
                'collaboration_id' => $activeCollaboration->id,
            ];
        }

        if ($restaurant->commission_rate_override !== null) {
            return [
                'rate' => round((float) $restaurant->commission_rate_override, 2),
                'source' => 'restaurant_override',
                'subscription_plan_id' => $planId,
                'collaboration_id' => null,
            ];
        }

        if ($subscription !== null && $subscription->plan !== null && $subscription->plan->commission_rate !== null) {
            return [
                'rate' => round((float) $subscription->plan->commission_rate, 2),
                'source' => 'subscription_plan',
                'subscription_plan_id' => $subscription->plan->id,
                'collaboration_id' => null,
            ];
        }

        if ($restaurant->commission_rate !== null) {
            return [
                'rate' => round((float) $restaurant->commission_rate, 2),
                'source' => 'restaurant_default',
                'subscription_plan_id' => $planId,
                'collaboration_id' => null,
            ];
        }

        return [
            'rate' => self::DEFAULT_RATE,
            'source' => 'platform_default',
            'subscription_plan_id' => $planId,
            'collaboration_id' => null,
        ];
    }

    public function findActiveCommissionCollaboration(RestaurantProfile $restaurant): ?Collaboration
    {
        $now = now();

        return Collaboration::query()
            ->where('status', Collaboration::STATUS_ACTIVE)
            ->whereNotNull('commission_rate_override')
            ->whereHas('participants', function ($query) use ($restaurant) {
                $query->where('participant_type', 'restaurant')
                    ->where('restaurant_profile_id', $restaurant->id);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->latest('id')
            ->first();
    }

    /**
     * Calculate commission, restaurant net food earning, and delivery margin
     * using integer-scaled cents arithmetic to prevent floating-point drift.
     *
     * @return array{
     *     eligible_subtotal: float,
     *     commission_rate: float,
     *     commission_amount: float,
     *     restaurant_earning: float,
     *     delivery_margin: float
     * }
     */
    public function calculateForOrder(
        float|int|string $subtotal,
        float|int|string $commissionRate,
        float|int|string $restaurantFundedDiscount = 0,
        float|int|string $deliveryFee = 0,
        float|int|string $riderEarning = 0
    ): array {
        $subtotalCents = max(0, (int) round(((float) $subtotal) * 100));
        $discountCents = max(0, (int) round(((float) $restaurantFundedDiscount) * 100));
        $eligibleSubtotalCents = max(0, $subtotalCents - $discountCents);

        $rateFloat = max(0.0, round((float) $commissionRate, 2));
        $rateBps = (int) round($rateFloat * 100);

        $commissionCents = (int) round(($eligibleSubtotalCents * $rateBps) / 10000);
        $restaurantEarningCents = max(0, $eligibleSubtotalCents - $commissionCents);

        $deliveryFeeCents = max(0, (int) round(((float) $deliveryFee) * 100));
        $riderEarningCents = max(0, (int) round(((float) $riderEarning) * 100));
        $deliveryMarginCents = $deliveryFeeCents - $riderEarningCents;

        return [
            'eligible_subtotal' => round($eligibleSubtotalCents / 100, 2),
            'commission_rate' => $rateFloat,
            'commission_amount' => round($commissionCents / 100, 2),
            'restaurant_earning' => round($restaurantEarningCents / 100, 2),
            'delivery_margin' => round($deliveryMarginCents / 100, 2),
        ];
    }

    /**
     * Resolve effective rate and compute full order financial snapshot.
     *
     * @return array{
     *     subscription_plan_id: int|null,
     *     rate_source: string,
     *     eligible_subtotal: float,
     *     commission_rate: float,
     *     commission_amount: float,
     *     restaurant_earning: float,
     *     delivery_margin: float
     * }
     */
    public function snapshotForRestaurantOrder(
        RestaurantProfile $restaurant,
        float|int|string $subtotal,
        float|int|string $restaurantFundedDiscount = 0,
        float|int|string $deliveryFee = 0,
        float|int|string $riderEarning = 0
    ): array {
        $resolved = $this->resolveEffectiveRate($restaurant);
        $calculated = $this->calculateForOrder(
            $subtotal,
            $resolved['rate'],
            $restaurantFundedDiscount,
            $deliveryFee,
            $riderEarning
        );

        return array_merge($calculated, [
            'subscription_plan_id' => $resolved['subscription_plan_id'],
            'rate_source' => $resolved['source'],
        ]);
    }

    public function findActiveSubscription(RestaurantProfile $restaurant): ?RestaurantSubscription
    {
        $now = now();

        return $restaurant->subscriptions()
            ->with('plan')
            ->where('status', 'active')
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->latest('id')
            ->first();
    }
}
