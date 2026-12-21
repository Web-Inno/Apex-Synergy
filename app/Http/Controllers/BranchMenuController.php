<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\RestaurantBranch;
use App\Services\MenuPublicationService;
use Illuminate\Http\JsonResponse;

class BranchMenuController extends Controller
{
    /**
     * Public menu for an approved restaurant branch with branch-level overrides applied.
     */
    public function __invoke(string $slug, MenuPublicationService $publicationService): JsonResponse
    {
        $branch = RestaurantBranch::query()
            ->where('slug', $slug)
            ->where('approval_status', 'approved')
            ->where('operating_status', 'online')
            ->whereHas('restaurantProfile', function ($query) {
                $query->where('approval_status', 'approved');
            })
            ->with([
                'restaurantProfile' => function ($query) {
                    $query->select(['id', 'name', 'slug', 'logo'])
                        ->with([
                            'menuCategories' => function ($catQuery) {
                                $catQuery->where('is_active', true)
                                    ->orderBy('sort_order')
                                    ->orderBy('name')
                                    ->with([
                                        'items' => function ($itemQuery) {
                                            $itemQuery->where('moderation_status', MenuItem::MODERATION_APPROVED)
                                                ->orderByDesc('is_featured')
                                                ->orderBy('name')
                                                ->with('variants');
                                        },
                                    ]);
                            },
                        ]);
                },
                'menuOverrides',
            ])
            ->firstOrFail();

        $canPublish = $publicationService->canPublishMenu($branch->restaurantProfile);

        if (! $canPublish) {
            return response()->json([
                'branch' => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'slug' => $branch->slug,
                    'operating_status' => $branch->operating_status,
                    'minimum_order_amount' => (float) $branch->minimum_order_amount,
                    'average_preparation_time' => $branch->average_preparation_time,
                ],
                'restaurant' => [
                    'id' => $branch->restaurantProfile->id,
                    'name' => $branch->restaurantProfile->name,
                    'slug' => $branch->restaurantProfile->slug,
                    'logo' => $branch->restaurantProfile->logo,
                ],
                'categories' => [],
            ]);
        }

        $overridesByItemId = $branch->menuOverrides->keyBy('menu_item_id');

        $categories = $branch->restaurantProfile->menuCategories
            ->map(function ($category) use ($overridesByItemId) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'sort_order' => $category->sort_order,
                    'items' => $category->items->map(function ($item) use ($overridesByItemId) {
                        $override = $overridesByItemId->get($item->id);
                        $effectivePrice = $override && $override->price_override !== null
                            ? (float) $override->price_override
                            : (float) $item->base_price;
                        $isAvailable = $override
                            ? (bool) ($item->is_available && $override->is_available)
                            : (bool) $item->is_available;

                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'description' => $item->description,
                            'image' => $item->image,
                            'base_price' => (float) $item->base_price,
                            'effective_price' => $effectivePrice,
                            'preparation_time' => $item->preparation_time,
                            'is_available' => $isAvailable,
                            'is_featured' => (bool) $item->is_featured,
                            'variants' => $item->variants->map(fn ($variant) => [
                                'id' => $variant->id,
                                'name' => $variant->name,
                                'price' => (float) $variant->price,
                                'is_available' => (bool) $variant->is_available,
                            ])->values(),
                        ];
                    })->values(),
                ];
            })
            ->filter(fn (array $category) => $category['items']->isNotEmpty())
            ->values();

        return response()->json([
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'slug' => $branch->slug,
                'operating_status' => $branch->operating_status,
                'minimum_order_amount' => (float) $branch->minimum_order_amount,
                'average_preparation_time' => $branch->average_preparation_time,
            ],
            'restaurant' => [
                'id' => $branch->restaurantProfile->id,
                'name' => $branch->restaurantProfile->name,
                'slug' => $branch->restaurantProfile->slug,
                'logo' => $branch->restaurantProfile->logo,
            ],
            'categories' => $categories,
        ]);
    }
}
