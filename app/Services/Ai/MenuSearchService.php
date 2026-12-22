<?php

namespace App\Services\Ai;

use App\Models\MenuItem;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Services\MenuPublicationService;
use App\Services\RestaurantMarketplaceEligibilityService;

class MenuSearchService
{
    public function __construct(
        private readonly RestaurantMarketplaceEligibilityService $eligibility,
        private readonly MenuPublicationService $publication,
        private readonly AiSecurityGuardService $guard,
    ) {}

    /**
     * Search marketplace-eligible restaurants (read-only, authoritative DB source).
     *
     * @return list<array<string, mixed>>
     */
    public function searchRestaurants(?string $query = null, ?string $cuisine = null, int $limit = 6): array
    {
        $limit = max(1, min(10, $limit));
        $search = trim((string) $query);
        $cuisineSlug = trim((string) $cuisine);

        $restaurants = $this->eligibility
            ->scopeMarketplaceEligible(RestaurantProfile::query())
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($cuisineSlug !== '', function ($q) use ($cuisineSlug) {
                $q->whereHas('cuisineCategories', function ($sub) use ($cuisineSlug) {
                    $sub->where('slug', $cuisineSlug)
                        ->orWhere('name', 'like', "%{$cuisineSlug}%");
                });
            })
            ->with([
                'cuisineCategories:id,name,slug',
                'branches' => function ($b) {
                    $b->where('approval_status', 'approved')
                        ->where('operating_status', 'online')
                        ->where('coverage_suspended', false)
                        ->whereNotIn('location_verification_status', ['pending', 'rejected'])
                        ->orderByDesc('is_main')
                        ->orderBy('name')
                        ->select([
                            'id',
                            'restaurant_profile_id',
                            'name',
                            'slug',
                            'city',
                            'township',
                            'minimum_order_amount',
                            'average_preparation_time',
                            'operating_status',
                        ]);
                },
            ])
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return $restaurants->map(function (RestaurantProfile $restaurant): array {
            $primaryBranch = $restaurant->branches->first();

            return [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'slug' => $restaurant->slug,
                'description' => $this->guard->sanitizeUntrustedData($restaurant->description, 160),
                'cuisines' => $restaurant->cuisineCategories->pluck('name')->values()->all(),
                'url' => route('restaurants.show', ['slug' => $restaurant->slug]),
                'branches' => $restaurant->branches->map(fn (RestaurantBranch $b): array => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'slug' => $b->slug,
                    'township' => $b->township,
                    'city' => $b->city,
                    'minimum_order_amount' => (float) $b->minimum_order_amount,
                    'average_preparation_time' => $b->average_preparation_time,
                    'operating_status' => $b->operating_status,
                ])->values()->all(),
                'primary_branch_slug' => $primaryBranch?->slug,
            ];
        })->values()->all();
    }

    /**
     * Cross-restaurant available menu search reusing HuHu eligibility, publication,
     * moderation, branch price override, branch availability, and variant availability rules.
     *
     * @return list<array<string, mixed>>
     */
    public function searchMenuItems(
        ?string $query = null,
        ?string $cuisine = null,
        ?float $maxPrice = null,
        ?float $minPrice = null,
        ?string $restaurantSlug = null,
        int $limit = 8,
    ): array {
        $limit = max(1, min(12, $limit));
        $search = trim((string) $query);
        $cuisineFilter = trim((string) $cuisine);
        $slugFilter = trim((string) $restaurantSlug);

        $eligibleRestaurantIds = $this->eligibility
            ->scopeMarketplaceEligible(RestaurantProfile::query())
            ->when($slugFilter !== '', fn ($q) => $q->where('slug', $slugFilter))
            ->when($cuisineFilter !== '', function ($q) use ($cuisineFilter) {
                $q->whereHas('cuisineCategories', function ($sub) use ($cuisineFilter) {
                    $sub->where('slug', $cuisineFilter)
                        ->orWhere('name', 'like', "%{$cuisineFilter}%");
                });
            })
            ->pluck('id');

        if ($eligibleRestaurantIds->isEmpty()) {
            return [];
        }

        $items = MenuItem::query()
            ->whereIn('restaurant_profile_id', $eligibleRestaurantIds)
            ->where('moderation_status', MenuItem::MODERATION_APPROVED)
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"));
                });
            })
            ->with([
                'category:id,name',
                'restaurantProfile:id,name,slug,approval_status',
                'restaurantProfile.branches' => function ($b) {
                    $b->where('approval_status', 'approved')
                        ->where('operating_status', 'online')
                        ->where('coverage_suspended', false)
                        ->whereNotIn('location_verification_status', ['pending', 'rejected'])
                        ->with('menuOverrides')
                        ->orderByDesc('is_main')
                        ->orderBy('name');
                },
                'variants' => fn ($v) => $v->where('is_available', true)->orderBy('price'),
                'addonGroups.addons' => fn ($a) => $a->where('is_available', true),
            ])
            ->orderByDesc('is_featured')
            ->orderBy('base_price')
            ->limit(40)
            ->get();

        $publishCache = [];
        $results = [];

        foreach ($items as $item) {
            $restaurant = $item->restaurantProfile;
            if (! $restaurant) {
                continue;
            }

            if (! array_key_exists($restaurant->id, $publishCache)) {
                $publishCache[$restaurant->id] = $this->publication->canPublishMenu($restaurant);
            }

            if (! $publishCache[$restaurant->id]) {
                continue;
            }

            foreach ($restaurant->branches as $branch) {
                $override = $branch->menuOverrides->firstWhere('menu_item_id', $item->id);
                $isAvailableAtBranch = $override
                    ? (bool) ($item->is_available && $override->is_available)
                    : (bool) $item->is_available;

                if (! $isAvailableAtBranch) {
                    continue;
                }

                $effectivePrice = $override && $override->price_override !== null
                    ? (float) $override->price_override
                    : (float) $item->base_price;

                if ($maxPrice !== null && $effectivePrice > $maxPrice) {
                    continue;
                }

                if ($minPrice !== null && $effectivePrice < $minPrice) {
                    continue;
                }

                $results[] = [
                    'menu_item_id' => $item->id,
                    'name' => $item->name,
                    'description' => $this->guard->sanitizeUntrustedData($item->description, 160),
                    'category' => $item->category?->name,
                    'image_url' => $item->image_url,
                    'effective_price' => $effectivePrice,
                    'currency' => 'MMK',
                    'is_available' => true,
                    'is_featured' => (bool) $item->is_featured,
                    'preparation_time' => $item->preparation_time ?? $branch->average_preparation_time,
                    'restaurant_id' => $restaurant->id,
                    'restaurant_name' => $restaurant->name,
                    'restaurant_slug' => $restaurant->slug,
                    'restaurant_url' => route('restaurants.show', ['slug' => $restaurant->slug]),
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'branch_slug' => $branch->slug,
                    'variants' => $item->variants->map(fn ($v): array => [
                        'id' => $v->id,
                        'name' => $v->name,
                        'price' => (float) $v->price,
                    ])->values()->all(),
                    'required_addon_groups' => $item->addonGroups
                        ->filter(fn ($g) => $g->min_selections > 0)
                        ->map(fn ($g): array => [
                            'id' => $g->id,
                            'name' => $g->name,
                            'min_selections' => $g->min_selections,
                            'max_selections' => $g->max_selections,
                            'addons' => $g->addons->map(fn ($a): array => [
                                'id' => $a->id,
                                'name' => $a->name,
                                'price' => (float) $a->price,
                            ])->values()->all(),
                        ])->values()->all(),
                ];

                // One best eligible online branch per matching item to keep results diverse
                break;
            }

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }

    /**
     * Retrieve a verified approved branch menu with overrides applied.
     *
     * @return array<string, mixed>|null
     */
    public function getBranchMenu(string $branchSlug): ?array
    {
        $branch = RestaurantBranch::query()
            ->where('slug', trim($branchSlug))
            ->where('approval_status', 'approved')
            ->where('operating_status', 'online')
            ->where('coverage_suspended', false)
            ->whereNotIn('location_verification_status', ['pending', 'rejected'])
            ->with([
                'restaurantProfile',
                'menuOverrides',
            ])
            ->first();

        if (! $branch || ! $branch->restaurantProfile) {
            return null;
        }

        if (! $this->eligibility->canAcceptOrders($branch->restaurantProfile, $branch)) {
            return null;
        }

        if (! $this->publication->canPublishMenu($branch->restaurantProfile)) {
            return null;
        }

        $items = $this->searchMenuItems(
            restaurantSlug: $branch->restaurantProfile->slug,
            limit: 12
        );

        return [
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'branch_slug' => $branch->slug,
            'restaurant_name' => $branch->restaurantProfile->name,
            'restaurant_slug' => $branch->restaurantProfile->slug,
            'restaurant_url' => route('restaurants.show', ['slug' => $branch->restaurantProfile->slug]),
            'minimum_order_amount' => (float) $branch->minimum_order_amount,
            'average_preparation_time' => $branch->average_preparation_time,
            'items' => $items,
        ];
    }
}
