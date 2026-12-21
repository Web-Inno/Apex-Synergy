<?php

use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Support\Facades\Gate;

function setupSubscriptionPolicyContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $ownerA = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $ownerB = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurantA = RestaurantProfile::create([
        'user_id' => $ownerA->id,
        'name' => 'Owner A Kitchen',
        'slug' => 'owner-a-kitchen',
        'phone' => '09500111001',
        'approval_status' => 'approved',
    ]);

    $restaurantB = RestaurantProfile::create([
        'user_id' => $ownerB->id,
        'name' => 'Owner B Kitchen',
        'slug' => 'owner-b-kitchen',
        'phone' => '09500111002',
        'approval_status' => 'approved',
    ]);

    $plan = SubscriptionPlan::where('slug', 'starter')->firstOrFail();

    $subscriptionA = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurantA->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'pending',
    ]);

    $subscriptionB = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurantB->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'pending',
    ]);

    return compact('admin', 'ownerA', 'ownerB', 'customer', 'restaurantA', 'restaurantB', 'plan', 'subscriptionA', 'subscriptionB');
}

test('restaurant owner can view and create their own subscription and is denied access to another restaurants subscription', function () {
    $ctx = setupSubscriptionPolicyContext();

    expect(Gate::forUser($ctx['ownerA'])->allows('view', $ctx['subscriptionA']))->toBeTrue()
        ->and(Gate::forUser($ctx['ownerA'])->denies('view', $ctx['subscriptionB']))->toBeTrue()
        ->and(Gate::forUser($ctx['ownerB'])->denies('view', $ctx['subscriptionA']))->toBeTrue();

    $this->actingAs($ctx['ownerA'])
        ->getJson(route('restaurant.subscriptions.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ctx['subscriptionA']->id);

    $this->actingAs($ctx['ownerA'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.restaurant_profile_id', $ctx['restaurantA']->id);
});

test('unauthorized users are denied subscription creation and administrative status updates', function () {
    $ctx = setupSubscriptionPolicyContext();

    expect(Gate::forUser($ctx['customer'])->denies('create', RestaurantSubscription::class))->toBeTrue()
        ->and(Gate::forUser($ctx['admin'])->denies('create', RestaurantSubscription::class))->toBeTrue()
        ->and(Gate::forUser($ctx['ownerA'])->denies('update', $ctx['subscriptionA']))->toBeTrue()
        ->and(Gate::forUser($ctx['customer'])->denies('update', $ctx['subscriptionA']))->toBeTrue();

    $this->actingAs($ctx['customer'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertForbidden();

    $this->actingAs($ctx['ownerA'])
        ->patchJson(route('admin.subscriptions.status', $ctx['subscriptionA']), [
            'status' => 'active',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['customer'])
        ->patchJson(route('admin.subscriptions.status', $ctx['subscriptionA']), [
            'status' => 'active',
        ])
        ->assertForbidden();
});

test('authorized administrator can update subscription status', function () {
    $ctx = setupSubscriptionPolicyContext();

    expect(Gate::forUser($ctx['admin'])->allows('update', $ctx['subscriptionA']))->toBeTrue()
        ->and(Gate::forUser($ctx['admin'])->allows('view', $ctx['subscriptionA']))->toBeTrue();

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.subscriptions.status', $ctx['subscriptionA']), [
            'status' => 'active',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'KBZ-POL-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');
});
