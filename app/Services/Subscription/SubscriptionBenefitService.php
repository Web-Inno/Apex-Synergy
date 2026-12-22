<?php

namespace App\Services\Subscription;

use App\Models\RestaurantProfile;
use App\Models\RestaurantServiceArea;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanFeature;

class SubscriptionBenefitService
{
    public function activeSubscription(RestaurantProfile $restaurant): ?RestaurantSubscription
    {
        $now = now();

        return $restaurant->subscriptions()
            ->with('plan')
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->latest('id')
            ->first();
    }

    public function getFeatureValue(RestaurantProfile $restaurant, string $featureCode, mixed $default = null): mixed
    {
        $subscription = $this->activeSubscription($restaurant);
        if ($subscription === null || $subscription->plan === null) {
            return $default;
        }

        $planFeature = SubscriptionPlanFeature::query()
            ->where('subscription_plan_id', $subscription->plan->id)
            ->whereHas('feature', fn ($q) => $q->where('code', $featureCode))
            ->with('feature')
            ->first();

        if ($planFeature !== null) {
            return match ($planFeature->feature?->value_type) {
                'boolean' => filter_var($planFeature->value, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $planFeature->value,
                'decimal' => (float) $planFeature->value,
                default => $planFeature->value,
            };
        }

        // Safe plan-level fallback defaults
        $slug = $subscription->plan->slug;

        return match ($featureCode) {
            'delivery_radius_km' => match ($slug) {
                'free', 'basic', 'starter' => 3.0,
                'standard', 'growth' => 5.0,
                'premium', 'pro' => 8.0,
                'enterprise' => 15.0,
                default => 5.0,
            },
            'ranking_boost' => match ($slug) {
                'standard', 'growth' => 0.4,
                'premium', 'pro' => 0.8,
                'enterprise' => 1.0,
                default => 0.0,
            },
            'advanced_reports' => (bool) ($subscription->plan->analytics_enabled ?? false),
            'create_promotions' => (bool) ($subscription->plan->promotional_tools_enabled ?? false),
            default => $default,
        };
    }

    public function hasFeature(RestaurantProfile $restaurant, string $featureCode): bool
    {
        return (bool) $this->getFeatureValue($restaurant, $featureCode, false);
    }

    public function getFeatureLimit(RestaurantProfile $restaurant, string $featureCode, float|int $default = 0): float|int
    {
        $val = $this->getFeatureValue($restaurant, $featureCode, $default);

        return is_numeric($val) ? $val + 0 : $default;
    }

    public function getPlanMaximumDeliveryRadius(?SubscriptionPlan $plan): float
    {
        if ($plan === null) {
            return (float) config('location.free_tier_radius_km', 3.0);
        }

        $planFeature = SubscriptionPlanFeature::query()
            ->where('subscription_plan_id', $plan->id)
            ->whereHas('feature', fn ($q) => $q->where('code', 'delivery_radius_km'))
            ->with('feature')
            ->first();

        if ($planFeature !== null && is_numeric($planFeature->value)) {
            return max(0.5, (float) $planFeature->value);
        }

        return max(0.5, (float) match ($plan->slug) {
            'free', 'basic', 'starter' => 3.0,
            'standard', 'growth' => 5.0,
            'premium', 'pro' => 8.0,
            'enterprise' => 15.0,
            default => 5.0,
        });
    }

    public function getMaximumDeliveryRadius(RestaurantProfile $restaurant): float
    {
        $subscription = $this->activeSubscription($restaurant);
        if ($subscription === null) {
            return (float) config('location.free_tier_radius_km', 3.0);
        }

        return $this->getPlanMaximumDeliveryRadius($subscription->plan);
    }

    public function getRankingBoost(RestaurantProfile $restaurant): float
    {
        $boost = (float) $this->getFeatureLimit($restaurant, 'ranking_boost', 0.0);

        return min(1.0, max(0.0, $boost));
    }

    public function canCreatePromotion(RestaurantProfile $restaurant): bool
    {
        return $this->hasFeature($restaurant, 'create_promotions');
    }

    public function canViewAdvancedReports(RestaurantProfile $restaurant): bool
    {
        return $this->hasFeature($restaurant, 'advanced_reports');
    }

    /**
     * Recalculate effective branch coverage after a subscription downgrade or expiration
     * without cancelling any existing accepted orders.
     */
    public function handleSubscriptionDowngrade(RestaurantProfile $restaurant): void
    {
        // Coverage configuration is retained for future plan upgrades. All customer-facing
        // checks call CoverageService, which applies the current plan cap dynamically.
        // Accepted orders retain their order-time coverage snapshot and are never cancelled.
    }
}
