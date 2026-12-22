<?php

namespace App\Services;

use App\Models\BranchMenuItem;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\RestaurantBranch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartMutationService
{
    public function __construct(
        private readonly CartPricingService $pricing,
        private readonly MenuPublicationService $publicationService,
        private readonly RestaurantMarketplaceEligibilityService $eligibilityService,
    ) {}

    /**
     * Authoritative single-branch add-to-cart workflow shared by CartController and confirmed AI actions.
     *
     * @param  list<int>  $addonIds
     * @return array{ok: bool, status: int, body: array<string, mixed>}
     */
    public function addItem(
        User $user,
        int $branchId,
        int $menuItemId,
        int $quantity,
        ?int $variantId = null,
        array $addonIds = [],
        ?string $specialInstructions = null,
        bool $replaceCart = false,
    ): array {
        $branch = RestaurantBranch::query()
            ->with('restaurantProfile')
            ->findOrFail($branchId);

        if (! $branch->restaurantProfile || ! $this->eligibilityService->canAcceptOrders($branch->restaurantProfile, $branch)) {
            return [
                'ok' => false,
                'status' => 422,
                'body' => [
                    'message' => 'This restaurant is currently unavailable. Please choose another restaurant.',
                ],
            ];
        }

        $item = MenuItem::query()->findOrFail($menuItemId);

        if ($item->restaurant_profile_id !== $branch->restaurant_profile_id) {
            return [
                'ok' => false,
                'status' => 422,
                'body' => [
                    'message' => 'The selected menu item does not belong to this restaurant branch.',
                ],
            ];
        }

        if (! $this->publicationService->isItemPubliclyOrderable($item, $branch->restaurantProfile)) {
            return [
                'ok' => false,
                'status' => 422,
                'body' => [
                    'message' => 'This menu item is not currently published for ordering.',
                ],
            ];
        }

        $override = BranchMenuItem::query()
            ->where('restaurant_branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->first();

        $itemAvailable = $override
            ? ($item->is_available && $override->is_available)
            : $item->is_available;

        if (! $itemAvailable) {
            return [
                'ok' => false,
                'status' => 422,
                'body' => [
                    'message' => 'This menu item is currently unavailable at this branch.',
                ],
            ];
        }

        $variant = null;
        if ($variantId !== null) {
            $variant = MenuItemVariant::query()->findOrFail($variantId);

            if ($variant->menu_item_id !== $item->id || ! $variant->is_available) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => 'The selected variant is invalid or unavailable for this item.',
                    ],
                ];
            }
        }

        $selectedAddonIds = collect($addonIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        $item->loadMissing('addonGroups.addons');
        $allowedAddons = $item->addonGroups
            ->flatMap(fn ($group) => $group->addons)
            ->keyBy('id');

        foreach ($selectedAddonIds as $addonId) {
            $addon = $allowedAddons->get($addonId);
            if (! $addon || ! $addon->is_available) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => 'One or more selected addons are invalid or unavailable for this item.',
                    ],
                ];
            }
        }

        foreach ($item->addonGroups as $group) {
            $groupAddonIds = $group->addons->pluck('id')->all();
            $selectedInGroup = $selectedAddonIds->filter(fn ($id) => in_array($id, $groupAddonIds, true))->count();

            if ($group->min_selections > 0 && $selectedInGroup < $group->min_selections) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => "Please select at least {$group->min_selections} option(s) for {$group->name}.",
                    ],
                ];
            }

            if ($group->max_selections > 0 && $selectedInGroup > $group->max_selections) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => "You may select at most {$group->max_selections} option(s) for {$group->name}.",
                    ],
                ];
            }
        }

        $userId = $user->id;
        $existingCart = Cart::query()->where('user_id', $userId)->first();

        if ($existingCart && $existingCart->restaurant_branch_id !== $branch->id && ! $replaceCart) {
            return [
                'ok' => false,
                'status' => 409,
                'body' => [
                    'message' => 'Your cart already contains items from another branch. Confirm to replace your cart.',
                    'requires_confirmation' => true,
                ],
            ];
        }

        $cart = DB::transaction(function () use ($userId, $branch, $item, $variant, $quantity, $specialInstructions, $existingCart, $replaceCart, $selectedAddonIds) {
            if ($existingCart && $existingCart->restaurant_branch_id !== $branch->id && $replaceCart) {
                $existingCart->items()->delete();
                $existingCart->update(['restaurant_branch_id' => $branch->id]);
                $cart = $existingCart;
            } else {
                $cart = $existingCart ?? Cart::create([
                    'user_id' => $userId,
                    'restaurant_branch_id' => $branch->id,
                ]);
            }

            $sortedAddonArray = $selectedAddonIds->all();

            $existingItem = $cart->items()
                ->with('addons')
                ->where('menu_item_id', $item->id)
                ->where('menu_item_variant_id', $variant?->id)
                ->where('special_instructions', $specialInstructions)
                ->get()
                ->first(function (CartItem $candidate) use ($sortedAddonArray) {
                    return $candidate->addons->pluck('addon_id')->map(fn ($id) => (int) $id)->sort()->values()->all() === $sortedAddonArray;
                });

            if ($existingItem) {
                $existingItem->update([
                    'quantity' => min(99, $existingItem->quantity + $quantity),
                ]);
            } else {
                $createdItem = $cart->items()->create([
                    'menu_item_id' => $item->id,
                    'menu_item_variant_id' => $variant?->id,
                    'quantity' => $quantity,
                    'special_instructions' => $specialInstructions,
                ]);

                foreach ($sortedAddonArray as $addonId) {
                    $createdItem->addons()->create([
                        'addon_id' => $addonId,
                        'quantity' => 1,
                    ]);
                }
            }

            return $cart->refresh();
        });

        return [
            'ok' => true,
            'status' => 201,
            'body' => $this->pricing->formatCart($cart),
        ];
    }
}
