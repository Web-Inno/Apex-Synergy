<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BranchMenuItem;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\RestaurantBranch;
use App\Services\CartPricingService;
use App\Services\MenuPublicationService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function show(Request $request, CartPricingService $pricing): JsonResponse
    {
        $cart = Cart::query()
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json($pricing->formatCart($cart));
    }

    public function storeItem(Request $request, CartPricingService $pricing, MenuPublicationService $publicationService): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_branch_id' => ['required', 'integer', 'exists:restaurant_branches,id'],
            'menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'menu_item_variant_id' => ['nullable', 'integer', 'exists:menu_item_variants,id'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer', 'exists:addons,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'special_instructions' => ['nullable', 'string', 'max:500'],
            'replace_cart' => ['sometimes', 'boolean'],
        ]);

        $branch = RestaurantBranch::query()
            ->with('restaurantProfile')
            ->findOrFail($validated['restaurant_branch_id']);

        if (! app(RestaurantMarketplaceEligibilityService::class)->canAcceptOrders($branch->restaurantProfile, $branch)) {
            return response()->json([
                'message' => 'This restaurant is currently unavailable. Please choose another restaurant.',
            ], 422);
        }

        $item = MenuItem::query()->findOrFail($validated['menu_item_id']);

        if ($item->restaurant_profile_id !== $branch->restaurant_profile_id) {
            return response()->json([
                'message' => 'The selected menu item does not belong to this restaurant branch.',
            ], 422);
        }

        if (! $publicationService->isItemPubliclyOrderable($item, $branch->restaurantProfile)) {
            return response()->json([
                'message' => 'This menu item is not currently published for ordering.',
            ], 422);
        }

        $override = BranchMenuItem::query()
            ->where('restaurant_branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->first();

        $itemAvailable = $override
            ? ($item->is_available && $override->is_available)
            : $item->is_available;

        if (! $itemAvailable) {
            return response()->json([
                'message' => 'This menu item is currently unavailable at this branch.',
            ], 422);
        }

        $variant = null;
        if (! empty($validated['menu_item_variant_id'])) {
            $variant = MenuItemVariant::query()->findOrFail($validated['menu_item_variant_id']);

            if ($variant->menu_item_id !== $item->id || ! $variant->is_available) {
                return response()->json([
                    'message' => 'The selected variant is invalid or unavailable for this item.',
                ], 422);
            }
        }

        $selectedAddonIds = collect($validated['addon_ids'] ?? [])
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
                return response()->json([
                    'message' => 'One or more selected addons are invalid or unavailable for this item.',
                ], 422);
            }
        }

        foreach ($item->addonGroups as $group) {
            $groupAddonIds = $group->addons->pluck('id')->all();
            $selectedInGroup = $selectedAddonIds->filter(fn ($id) => in_array($id, $groupAddonIds, true))->count();

            if ($group->min_selections > 0 && $selectedInGroup < $group->min_selections) {
                return response()->json([
                    'message' => "Please select at least {$group->min_selections} option(s) for {$group->name}.",
                ], 422);
            }

            if ($group->max_selections > 0 && $selectedInGroup > $group->max_selections) {
                return response()->json([
                    'message' => "You may select at most {$group->max_selections} option(s) for {$group->name}.",
                ], 422);
            }
        }

        $userId = $request->user()->id;
        $replaceCart = (bool) ($validated['replace_cart'] ?? false);

        $existingCart = Cart::query()->where('user_id', $userId)->first();

        if ($existingCart && $existingCart->restaurant_branch_id !== $branch->id && ! $replaceCart) {
            return response()->json([
                'message' => 'Your cart already contains items from another branch. Confirm to replace your cart.',
                'requires_confirmation' => true,
            ], 409);
        }

        $cart = DB::transaction(function () use ($userId, $branch, $item, $variant, $validated, $existingCart, $replaceCart, $selectedAddonIds) {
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

            $instructions = $validated['special_instructions'] ?? null;
            $sortedAddonArray = $selectedAddonIds->all();

            $existingItem = $cart->items()
                ->with('addons')
                ->where('menu_item_id', $item->id)
                ->where('menu_item_variant_id', $variant?->id)
                ->where('special_instructions', $instructions)
                ->get()
                ->first(function (CartItem $candidate) use ($sortedAddonArray) {
                    return $candidate->addons->pluck('addon_id')->map(fn ($id) => (int) $id)->sort()->values()->all() === $sortedAddonArray;
                });

            if ($existingItem) {
                $existingItem->update([
                    'quantity' => min(99, $existingItem->quantity + $validated['quantity']),
                ]);
            } else {
                $createdItem = $cart->items()->create([
                    'menu_item_id' => $item->id,
                    'menu_item_variant_id' => $variant?->id,
                    'quantity' => $validated['quantity'],
                    'special_instructions' => $instructions,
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

        return response()->json($pricing->formatCart($cart), 201);
    }

    public function updateItem(Request $request, CartItem $cartItem, CartPricingService $pricing): JsonResponse
    {
        $cart = $cartItem->cart;
        abort_unless($cart && $cart->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:99'],
            'special_instructions' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $cartItem->update($validated);

        return response()->json($pricing->formatCart($cart->refresh()));
    }

    public function destroyItem(Request $request, CartItem $cartItem, CartPricingService $pricing): JsonResponse
    {
        $cart = $cartItem->cart;
        abort_unless($cart && $cart->user_id === $request->user()->id, 403);

        $cartItem->delete();

        if ($cart->items()->count() === 0) {
            $cart->delete();

            return response()->json($pricing->formatCart(null));
        }

        return response()->json($pricing->formatCart($cart->refresh()));
    }

    public function clear(Request $request, CartPricingService $pricing): JsonResponse
    {
        Cart::query()
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json($pricing->formatCart(null));
    }
}
