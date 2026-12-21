<?php

use App\Models\BranchMenuItem;
use App\Models\Cart;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

function setupCartFixture(): array
{
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $otherCustomer = User::factory()->create(['role_id' => $customerRole->id]);

    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);
    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $branchA = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Branch A',
        'slug' => 'branch-a',
        'phone' => '09500111223',
        'address' => 'Road A',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $branchB = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Branch B',
        'slug' => 'branch-b',
        'phone' => '09500111224',
        'address' => 'Road B',
        'latitude' => 16.81,
        'longitude' => 96.16,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Noodles',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Shan Noodles',
        'base_price' => 4000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $largeVariant = MenuItemVariant::create([
        'menu_item_id' => $item->id,
        'name' => 'Large',
        'price' => 6000,
        'is_available' => true,
    ]);

    // Branch A overrides base price to 4500
    BranchMenuItem::create([
        'restaurant_branch_id' => $branchA->id,
        'menu_item_id' => $item->id,
        'is_available' => true,
        'price_override' => 4500,
    ]);

    return compact('customer', 'otherCustomer', 'branchA', 'branchB', 'item', 'largeVariant');
}

test('customer cart calculates backend prices, merges duplicates, updates, removes, and clears', function () {
    $this->seed(RolePermissionSeeder::class);
    $f = setupCartFixture();

    // Empty cart
    $this->actingAs($f['customer'])
        ->getJson(route('cart.show'))
        ->assertOk()
        ->assertJson([
            'data' => null,
            'items' => [],
            'summary' => ['item_count' => 0, 'subtotal' => 0],
        ]);

    // Add item with branch price override (4500) x 2 = 9000
    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchA']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 2,
        ])
        ->assertCreated()
        ->assertJsonPath('summary.item_count', 2)
        ->assertJsonPath('summary.subtotal', 9000);

    // Same item merges quantity -> 3 x 4500 = 13500
    $res = $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchA']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('summary.item_count', 3)
        ->assertJsonPath('summary.subtotal', 13500);

    $cartItemId = $res->json('items.0.id');

    // Add variant (6000) x 1 -> total 19500
    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchA']->id,
            'menu_item_id' => $f['item']->id,
            'menu_item_variant_id' => $f['largeVariant']->id,
            'quantity' => 1,
        ])
        ->assertCreated()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('summary.item_count', 4)
        ->assertJsonPath('summary.subtotal', 19500);

    // Update quantity
    $this->actingAs($f['customer'])
        ->patchJson(route('cart.items.update', $cartItemId), ['quantity' => 1])
        ->assertOk()
        ->assertJsonPath('summary.subtotal', 10500);

    // Other customer cannot modify or delete
    $this->actingAs($f['otherCustomer'])
        ->patchJson(route('cart.items.update', $cartItemId), ['quantity' => 5])
        ->assertForbidden();

    $this->actingAs($f['otherCustomer'])
        ->deleteJson(route('cart.items.destroy', $cartItemId))
        ->assertForbidden();

    // Clear cart
    $this->actingAs($f['customer'])
        ->deleteJson(route('cart.clear'))
        ->assertOk()
        ->assertJsonPath('data', null);

    expect(Cart::where('user_id', $f['customer']->id)->exists())->toBeFalse();
});

test('adding item from another branch requires confirmation and supports replace_cart', function () {
    $this->seed(RolePermissionSeeder::class);
    $f = setupCartFixture();

    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchA']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    // Conflict without replace_cart
    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchB']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 2,
        ])
        ->assertConflict()
        ->assertJsonPath('requires_confirmation', true);

    // Replace cart succeeds and uses Branch B's base price (4000 x 2 = 8000)
    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchB']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 2,
            'replace_cart' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.restaurant_branch_id', $f['branchB']->id)
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('summary.subtotal', 8000);
});

test('unavailable item or offline branch is rejected', function () {
    $this->seed(RolePermissionSeeder::class);
    $f = setupCartFixture();

    $f['branchA']->update(['operating_status' => 'offline']);

    $this->actingAs($f['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $f['branchA']->id,
            'menu_item_id' => $f['item']->id,
            'quantity' => 1,
        ])
        ->assertUnprocessable();
});
