<?php

namespace App\Services;

use App\Models\BranchMenuItem;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;

class CartPricingService
{
    /**
     * Resolve effective unit price for an item/variant at a given branch.
     */
    public function resolveUnitPrice(
        MenuItem $item,
        ?MenuItemVariant $variant,
        ?BranchMenuItem $override
    ): float {
        if ($variant !== null) {
            return (float) $variant->price;
        }

        if ($override !== null && $override->price_override !== null) {
            return (float) $override->price_override;
        }

        return (float) $item->base_price;
    }

    /**
     * Format a cart with backend-calculated line totals and subtotal.
     *
     * @return array<string, mixed>
     */
    public function formatCart(?Cart $cart): array
    {
        if (! $cart) {
            return [
                'data' => null,
                'items' => [],
                'summary' => [
                    'item_count' => 0,
                    'subtotal' => 0.0,
                ],
            ];
        }

        $cart->loadMissing([
            'branch:id,restaurant_profile_id,name,slug,operating_status,minimum_order_amount',
            'branch.restaurantProfile:id,name,slug,logo',
            'branch.menuOverrides',
            'items.menuItem',
            'items.variant',
            'items.addons.addon',
        ]);

        $overridesByItemId = $cart->branch->menuOverrides->keyBy('menu_item_id');

        $subtotal = 0.0;
        $itemCount = 0;

        $items = $cart->items->map(function (CartItem $cartItem) use ($overridesByItemId, &$subtotal, &$itemCount) {
            $override = $overridesByItemId->get($cartItem->menu_item_id);
            $unitPrice = $this->resolveUnitPrice($cartItem->menuItem, $cartItem->variant, $override);

            $addons = $cartItem->addons->map(function ($cartAddon) {
                $addonPrice = round((float) ($cartAddon->addon?->price ?? 0), 2);

                return [
                    'addon_id' => $cartAddon->addon_id,
                    'name' => $cartAddon->addon?->name,
                    'unit_price' => $addonPrice,
                    'quantity' => $cartAddon->quantity,
                ];
            })->values();

            $addonUnitTotal = round((float) $addons->sum(fn ($a) => $a['unit_price'] * $a['quantity']), 2);
            $addonTotal = round($addonUnitTotal * $cartItem->quantity, 2);
            $lineTotal = round(($unitPrice + $addonUnitTotal) * $cartItem->quantity, 2);

            $subtotal += $lineTotal;
            $itemCount += $cartItem->quantity;

            return [
                'id' => $cartItem->id,
                'menu_item_id' => $cartItem->menu_item_id,
                'menu_item_name' => $cartItem->menuItem->name,
                'menu_item_image' => $cartItem->menuItem->image,
                'menu_item_variant_id' => $cartItem->menu_item_variant_id,
                'variant_name' => $cartItem->variant?->name,
                'unit_price' => $unitPrice,
                'quantity' => $cartItem->quantity,
                'addon_total' => $addonTotal,
                'addons' => $addons->all(),
                'line_total' => $lineTotal,
                'special_instructions' => $cartItem->special_instructions,
            ];
        })->values();

        return [
            'data' => [
                'id' => $cart->id,
                'restaurant_branch_id' => $cart->restaurant_branch_id,
                'branch' => [
                    'id' => $cart->branch->id,
                    'name' => $cart->branch->name,
                    'slug' => $cart->branch->slug,
                    'operating_status' => $cart->branch->operating_status,
                    'minimum_order_amount' => (float) $cart->branch->minimum_order_amount,
                ],
                'restaurant' => [
                    'id' => $cart->branch->restaurantProfile->id,
                    'name' => $cart->branch->restaurantProfile->name,
                    'slug' => $cart->branch->restaurantProfile->slug,
                    'logo' => $cart->branch->restaurantProfile->logo,
                ],
            ],
            'items' => $items,
            'summary' => [
                'item_count' => $itemCount,
                'subtotal' => round($subtotal, 2),
            ],
        ];
    }
}
