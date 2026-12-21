<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;

class MenuPublicationService
{
    public const POLICY_SLUG = 'merchant-content-policy';

    public function currentContentPolicy(): ?PublicPage
    {
        return PublicPage::query()
            ->where('slug', self::POLICY_SLUG)
            ->where('is_published', true)
            ->first();
    }

    public function hasAcceptedCurrentPolicy(RestaurantProfile $profile): bool
    {
        $policy = $this->currentContentPolicy();

        if (! $policy) {
            return false;
        }

        return MerchantPolicyAcceptance::query()
            ->where('restaurant_profile_id', $profile->id)
            ->where('public_page_id', $policy->id)
            ->where('policy_version', $policy->version)
            ->exists();
    }

    public function currentPolicyAcceptance(RestaurantProfile $profile): ?MerchantPolicyAcceptance
    {
        $policy = $this->currentContentPolicy();

        if (! $policy) {
            return null;
        }

        return MerchantPolicyAcceptance::query()
            ->where('restaurant_profile_id', $profile->id)
            ->where('public_page_id', $policy->id)
            ->where('policy_version', $policy->version)
            ->first();
    }

    public function validSubscription(RestaurantProfile $profile): ?RestaurantSubscription
    {
        $now = now();

        $subscription = $profile->subscriptions()
            ->with('plan')
            ->where('status', 'active')
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->where('ends_at', '>', $now)
                    ->orWhere(function ($lifetimeQuery) {
                        $lifetimeQuery->whereNull('ends_at')
                            ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true));
                    });
            })
            ->latest('starts_at')
            ->latest('id')
            ->first();

        return $subscription && $subscription->isActive() ? $subscription : null;
    }

    /**
     * Quota counts all pending and approved menu items across the restaurant.
     */
    public function countedMenuItemsCount(RestaurantProfile $profile): int
    {
        return $profile->menuItems()
            ->whereIn('moderation_status', [MenuItem::MODERATION_PENDING, MenuItem::MODERATION_APPROVED])
            ->count();
    }

    public function submissionBlockReason(RestaurantProfile $profile, bool $requiresNewQuotaSlot = true): ?string
    {
        if (! $this->hasAcceptedCurrentPolicy($profile)) {
            return 'You must accept the current Merchant Content Policy before submitting menu items.';
        }

        $subscription = $this->validSubscription($profile);

        if (! $subscription) {
            return 'An active, valid subscription is required to submit menu items.';
        }

        if ($requiresNewQuotaSlot && $this->countedMenuItemsCount($profile) >= $subscription->max_menu_items_snapshot) {
            return "Menu item quota reached ({$subscription->max_menu_items_snapshot} pending/approved items maximum for your plan).";
        }

        return null;
    }

    public function canPublishMenu(RestaurantProfile $profile): bool
    {
        if (! $this->hasAcceptedCurrentPolicy($profile)) {
            return false;
        }

        $subscription = $this->validSubscription($profile);

        if (! $subscription) {
            return false;
        }

        return $this->countedMenuItemsCount($profile) <= $subscription->max_menu_items_snapshot;
    }

    public function isItemPubliclyOrderable(MenuItem $item, RestaurantProfile $profile): bool
    {
        return $item->moderation_status === MenuItem::MODERATION_APPROVED
            && $this->canPublishMenu($profile);
    }
}
