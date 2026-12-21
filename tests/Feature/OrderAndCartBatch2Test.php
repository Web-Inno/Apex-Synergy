<?php

use App\Models\Cart;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\User;
use App\Services\OrderStatusService;

test('cart, order snapshots, and status state machine work properly', function () {
    $customer = User::factory()->create();
    $owner = User::factory()->create();

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Sunset Wok',
        'slug' => 'sunset-wok',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'sunset-wok-main',
        'phone' => '09500111223',
        'address' => 'Main Rd',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Stir Fry',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Fried Rice',
        'base_price' => 4000,
    ]);

    $variant = MenuItemVariant::create([
        'menu_item_id' => $item->id,
        'name' => 'Large',
        'price' => 5500,
    ]);

    $cart = Cart::create([
        'user_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
    ]);

    $cart->items()->create([
        'menu_item_id' => $item->id,
        'menu_item_variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    expect($cart->items)->toHaveCount(1)
        ->and($cart->branch->id)->toBe($branch->id);

    $order = Order::create([
        'order_number' => 'ORD-20261221-000001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 11000,
        'delivery_fee' => 2000,
        'total_amount' => 13000,
        'commission_rate' => 15,
        'commission_amount' => 1650,
        'recipient_name' => 'Customer Name',
        'recipient_phone' => '09999000111',
        'delivery_address' => 'Yangon',
        'placed_at' => now(),
    ]);

    $order->items()->create([
        'menu_item_id' => $item->id,
        'menu_item_variant_id' => $variant->id,
        'item_name' => 'Fried Rice',
        'variant_name' => 'Large',
        'unit_price' => 5500,
        'quantity' => 2,
        'addon_total' => 0,
        'line_total' => 11000,
    ]);

    expect($order->items)->toHaveCount(1)
        ->and((float) $order->items->first()->line_total)->toBe(11000.0);

    $service = app(OrderStatusService::class);

    // Invalid jump rejected
    expect(fn () => $service->transition($order, 'completed', $owner))
        ->toThrow(InvalidArgumentException::class);

    // Valid lifecycle transitions
    $order = $service->transition($order, 'accepted', $owner, 'Order accepted');
    expect($order->order_status)->toBe('accepted')
        ->and($order->accepted_at)->not->toBeNull();

    $order = $service->transition($order, 'preparing', $owner);
    $order = $service->transition($order, 'ready_for_pickup', $owner);
    $order = $service->transition($order, 'picked_up', $owner);
    $order = $service->transition($order, 'on_the_way', $owner);
    $order = $service->transition($order, 'delivered', $owner);
    $order = $service->transition($order, 'completed', $owner);

    expect($order->order_status)->toBe('completed')
        ->and($order->completed_at)->not->toBeNull()
        ->and($order->statusHistories()->count())->toBe(7);
});
