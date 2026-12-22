<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartMutationService;
use App\Services\CartPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request, CartPricingService $pricing): JsonResponse
    {
        $cart = Cart::query()
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json($pricing->formatCart($cart));
    }

    public function storeItem(Request $request, CartMutationService $cartMutation): JsonResponse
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

        $result = $cartMutation->addItem(
            user: $request->user(),
            branchId: (int) $validated['restaurant_branch_id'],
            menuItemId: (int) $validated['menu_item_id'],
            quantity: (int) $validated['quantity'],
            variantId: ! empty($validated['menu_item_variant_id']) ? (int) $validated['menu_item_variant_id'] : null,
            addonIds: $validated['addon_ids'] ?? [],
            specialInstructions: $validated['special_instructions'] ?? null,
            replaceCart: (bool) ($validated['replace_cart'] ?? false),
        );

        return response()->json($result['body'], $result['status']);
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
