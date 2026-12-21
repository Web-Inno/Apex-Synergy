<?php

use App\Models\CustomerAddress;
use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;

test('user profile and address relationships work', function () {
    $user = User::factory()->create();

    $address = CustomerAddress::create([
        'user_id' => $user->id,
        'label' => 'Home',
        'recipient_name' => 'Test Customer',
        'contact_phone' => '09123456789',
        'address_line' => '123 Main Street',
        'city' => 'Yangon',
        'latitude' => 16.8409000,
        'longitude' => 96.1735000,
        'is_default' => true,
    ]);

    $biker = DeliveryPartnerProfile::create([
        'user_id' => $user->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
    ]);

    expect($user->customerAddresses()->pluck('id')->all())->toBe([$address->id])
        ->and($user->deliveryPartnerProfile->id)->toBe($biker->id)
        ->and($biker->isApproved())->toBeTrue();
});

test('restaurant branch limit respects active subscription snapshot', function () {
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Apex Kitchen',
        'slug' => 'apex-kitchen',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    expect($restaurant->canCreateBranch())->toBeFalse();

    $plan = SubscriptionPlan::create([
        'name' => 'Starter',
        'slug' => 'starter',
        'price' => 30000,
        'billing_cycle' => 'monthly',
        'max_branches' => 2,
    ]);

    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 2,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $restaurant->refresh();
    expect($restaurant->canCreateBranch())->toBeTrue();

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Downtown Branch',
        'slug' => 'apex-kitchen-downtown',
        'phone' => '09111222333',
        'address' => 'Downtown Yangon',
        'latitude' => 16.7740000,
        'longitude' => 96.1580000,
        'is_main' => true,
        'approval_status' => 'approved',
    ]);

    expect($restaurant->canCreateBranch())->toBeTrue();

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Hledan Branch',
        'slug' => 'apex-kitchen-hledan',
        'phone' => '09111222334',
        'address' => 'Hledan, Yangon',
        'latitude' => 16.8260000,
        'longitude' => 96.1300000,
        'approval_status' => 'pending',
    ]);

    expect($restaurant->canCreateBranch())->toBeFalse();
});
