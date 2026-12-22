<?php

namespace App\Services;

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Services\Location\CoverageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class RestaurantMarketplaceEligibilityService
{
    private const CACHE_PREFIX = 'marketplace:eligibility:restaurant:';

    public function isRestaurantApproved(RestaurantProfile $restaurant): bool
    {
        return $restaurant->approval_status === 'approved';
    }

    public function activeValidSubscription(RestaurantProfile $restaurant): ?RestaurantSubscription
    {
        $now = now();

        $subscription = $restaurant->subscriptions()
            ->with(['plan', 'invoice'])
            ->where('status', 'active')
            ->confirmedPayment()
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

        if ($subscription === null || ! $subscription->isActive()) {
            return null;
        }

        return $subscription;
    }

    /**
     * @return Collection<int, RestaurantSubscription>
     */
    public function scheduledSubscriptions(RestaurantProfile $restaurant): Collection
    {
        $now = now();

        return $restaurant->subscriptions()
            ->with(['plan', 'invoice'])
            ->where('status', 'active')
            ->confirmedPayment()
            ->whereNotNull('starts_at')
            ->where('starts_at', '>', $now)
            ->where(function ($query) {
                $query->whereColumn('ends_at', '>', 'starts_at')
                    ->orWhere(function ($lifetimeQuery) {
                        $lifetimeQuery->whereNull('ends_at')
                            ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true));
                    });
            })
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }

    public function nextScheduledSubscription(RestaurantProfile $restaurant): ?RestaurantSubscription
    {
        return $this->scheduledSubscriptions($restaurant)->first();
    }

    public function hasActiveOrScheduledCoverageAfter(RestaurantSubscription $subscription): bool
    {
        if ($subscription->ends_at === null) {
            return true;
        }

        $boundary = $subscription->ends_at;

        return RestaurantSubscription::query()
            ->where('restaurant_profile_id', $subscription->restaurant_profile_id)
            ->whereKeyNot($subscription->id)
            ->where('status', 'active')
            ->confirmedPayment()
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', $boundary)
            ->where(function ($query) use ($boundary) {
                $query->where('ends_at', '>', $boundary)
                    ->orWhere(function ($lifetimeQuery) {
                        $lifetimeQuery->whereNull('ends_at')
                            ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true));
                    });
            })
            ->exists();
    }

    public function hasValidSubscription(RestaurantProfile $restaurant): bool
    {
        $cacheKey = self::CACHE_PREFIX.$restaurant->id.':sub';

        $cached = Cache::get($cacheKey);
        if (is_bool($cached)) {
            return $cached;
        }

        $sub = $this->activeValidSubscription($restaurant);
        $valid = $sub !== null;

        if ($valid && $sub->ends_at !== null) {
            $ttl = max(1, min(300, (int) now()->diffInSeconds($sub->ends_at, false)));
            Cache::put($cacheKey, true, $ttl);
        } elseif (! $valid) {
            $nextScheduled = $this->nextScheduledSubscription($restaurant);
            $ttl = 60;
            if ($nextScheduled !== null && $nextScheduled->starts_at !== null) {
                $ttl = max(1, min(60, (int) now()->diffInSeconds($nextScheduled->starts_at, false)));
            }
            Cache::put($cacheKey, false, $ttl);
        }

        return $valid;
    }

    public function isBranchEligible(RestaurantBranch $branch): bool
    {
        return $branch->approval_status === 'approved'
            && $branch->operating_status === 'online'
            && ! $branch->coverage_suspended
            && ! in_array($branch->location_verification_status, ['pending', 'rejected'], true);
    }

    public function canPublishMenu(RestaurantProfile $restaurant): bool
    {
        return app(MenuPublicationService::class)->canPublishMenu($restaurant);
    }

    public function canAppearInMarketplace(RestaurantProfile $restaurant): bool
    {
        if (! $this->isRestaurantApproved($restaurant)) {
            return false;
        }

        if (! $this->hasValidSubscription($restaurant)) {
            return false;
        }

        return $restaurant->branches()
            ->where('approval_status', 'approved')
            ->where('operating_status', 'online')
            ->where('coverage_suspended', false)
            ->whereNotIn('location_verification_status', ['pending', 'rejected'])
            ->exists();
    }

    public function canAcceptOrders(RestaurantProfile $restaurant, ?RestaurantBranch $branch = null): bool
    {
        if (! $this->isRestaurantApproved($restaurant) || ! $this->hasValidSubscription($restaurant)) {
            return false;
        }

        if ($branch !== null) {
            return $branch->restaurant_profile_id === $restaurant->id && $this->isBranchEligible($branch);
        }

        return $this->canAppearInMarketplace($restaurant);
    }

    public function canServeCustomerLocation(RestaurantBranch $branch, float $lat, float $lng): bool
    {
        try {
            app(CoverageService::class)->validateCoverage($branch, $lat, $lng, true);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function getEligibilityFailureReason(RestaurantProfile $restaurant, ?RestaurantBranch $branch = null): ?string
    {
        if ($restaurant->approval_status !== 'approved') {
            return 'Restaurant approval is pending or rejected.';
        }

        $latestSub = $restaurant->subscriptions()->with(['plan', 'invoice'])->latest('id')->first();
        if (! $this->hasValidSubscription($restaurant)) {
            if ($latestSub === null) {
                return 'No active subscription found.';
            }
            if ($latestSub->status === 'suspended') {
                return 'Subscription is suspended.';
            }
            if ($latestSub->status === 'pending') {
                return 'Subscription activation or payment is pending.';
            }
            if ($latestSub->invoice !== null && $latestSub->invoice->status !== SubscriptionInvoice::STATUS_PAID && (float) ($latestSub->plan?->price ?? 0) > 0) {
                return 'Subscription payment is pending confirmation.';
            }
            if ($latestSub->status === 'expired' || ($latestSub->ends_at !== null && $latestSub->ends_at->lte(now()))) {
                return 'Subscription has expired.';
            }
            if ($latestSub->status === 'active' && $latestSub->starts_at !== null && $latestSub->starts_at->gt(now())) {
                return 'Subscription is scheduled to start on '.$latestSub->starts_at->toDateTimeString().'.';
            }

            return 'Subscription is not active.';
        }

        if ($branch !== null) {
            if ($branch->approval_status !== 'approved') {
                return 'Branch approval is pending.';
            }
            if ($branch->operating_status !== 'online') {
                return 'Branch is currently offline.';
            }
            if ($branch->coverage_suspended) {
                return 'Branch delivery coverage is temporarily suspended.';
            }
            if (in_array($branch->location_verification_status, ['pending', 'rejected'], true)) {
                return 'Branch location verification is pending.';
            }

            return null;
        }

        $hasEligibleBranch = $restaurant->branches()
            ->where('approval_status', 'approved')
            ->where('operating_status', 'online')
            ->where('coverage_suspended', false)
            ->whereNotIn('location_verification_status', ['pending', 'rejected'])
            ->exists();

        if (! $hasEligibleBranch) {
            return 'No approved online branch is available.';
        }

        return null;
    }

    /**
     * Database-level scope for marketplace-eligible restaurants.
     *
     * @param  Builder<RestaurantProfile>  $query
     * @return Builder<RestaurantProfile>
     */
    public function scopeMarketplaceEligible(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('approval_status', 'approved')
            ->whereHas('subscriptions', function ($subQuery) use ($now) {
                $subQuery->where('status', 'active')
                    ->whereNotNull('starts_at')
                    ->where('starts_at', '<=', $now)
                    ->where(function ($expiryQuery) use ($now) {
                        $expiryQuery->where('ends_at', '>', $now)
                            ->orWhere(function ($lifetimeQuery) {
                                $lifetimeQuery->whereNull('ends_at')
                                    ->whereHas('plan', fn ($planQuery) => $planQuery->where('is_lifetime', true));
                            });
                    })
                    ->where(function ($paymentQuery) {
                        $paymentQuery->where('is_complimentary', true)
                            ->orWhereHas('plan', fn ($planQuery) => $planQuery->where('price', '<=', 0))
                            ->orWhereDoesntHave('invoice')
                            ->orWhereHas('invoice', fn ($invQuery) => $invQuery->where('status', SubscriptionInvoice::STATUS_PAID));
                    });
            })
            ->whereHas('branches', function ($branchQuery) {
                $branchQuery->where('approval_status', 'approved')
                    ->where('operating_status', 'online')
                    ->where('coverage_suspended', false)
                    ->whereNotIn('location_verification_status', ['pending', 'rejected']);
            });
    }

    public function invalidateCache(int $restaurantProfileId): void
    {
        Cache::forget(self::CACHE_PREFIX.$restaurantProfileId.':sub');
    }
}
