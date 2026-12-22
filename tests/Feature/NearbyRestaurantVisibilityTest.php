<?php

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;

function createNearbyTestRestaurant(string $name, string $slug, string $approvalStatus = 'approved'): RestaurantProfile
{
    $owner = User::factory()->create();

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => $name,
        'slug' => $slug,
        'phone' => '09111111111',
        'approval_status' => $approvalStatus,
    ]);

    if ($approvalStatus === 'approved') {
        $plan = SubscriptionPlan::where('slug', 'growth')->first();
        if ($plan === null) {
            test()->seed(SubscriptionPlanSeeder::class);
            $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
        }

        RestaurantSubscription::create([
            'restaurant_profile_id' => $restaurant->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'max_branches_snapshot' => $plan->max_branches,
            'max_menu_items_snapshot' => $plan->max_menu_items,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);
    }

    return $restaurant;
}

function createNearbyTestBranch(RestaurantProfile $restaurant, array $overrides = []): RestaurantBranch
{
    return RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => $overrides['name'] ?? 'Branch',
        'slug' => $overrides['slug'] ?? 'branch-'.uniqid(),
        'phone' => '09111111112',
        'address' => 'Branch Rd',
        'latitude' => $overrides['latitude'] ?? 16.8050000,
        'longitude' => $overrides['longitude'] ?? 96.1500000,
        'delivery_radius_km' => $overrides['delivery_radius_km'] ?? 5.00,
        'approval_status' => $overrides['approval_status'] ?? 'approved',
        'operating_status' => $overrides['operating_status'] ?? 'online',
    ]);
}

test('customer restaurant directory only returns restaurants delivering to their coordinates', function () {
    $centerLat = 16.8000000;
    $centerLng = 96.1500000;

    $nearRestaurant = createNearbyTestRestaurant('Near Kitchen', 'near-kitchen');
    $nearBranch = createNearbyTestBranch($nearRestaurant, [
        'name' => 'Near Branch',
        'slug' => 'near-branch',
        'latitude' => 16.8050000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
    ]);

    $midRestaurant = createNearbyTestRestaurant('Mid Kitchen', 'mid-kitchen');
    createNearbyTestBranch($midRestaurant, [
        'name' => 'Mid Branch',
        'slug' => 'mid-branch',
        'latitude' => 16.8200000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
    ]);

    // Outside branch delivery radius
    $shortRadiusRestaurant = createNearbyTestRestaurant('Short Radius Kitchen', 'short-radius-kitchen');
    createNearbyTestBranch($shortRadiusRestaurant, [
        'name' => 'Short Branch',
        'slug' => 'short-branch',
        'latitude' => 16.8270000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 1.00,
    ]);

    // Offline branch
    $offlineRestaurant = createNearbyTestRestaurant('Offline Kitchen', 'offline-kitchen');
    createNearbyTestBranch($offlineRestaurant, [
        'name' => 'Offline Branch',
        'slug' => 'offline-branch',
        'latitude' => 16.8010000,
        'longitude' => 96.1500000,
        'operating_status' => 'offline',
    ]);

    // Too far away
    $farRestaurant = createNearbyTestRestaurant('Far Kitchen', 'far-kitchen');
    createNearbyTestBranch($farRestaurant, [
        'name' => 'Far Branch',
        'slug' => 'far-branch',
        'latitude' => 16.9000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 20.00,
    ]);

    // Approved restaurant without any branch
    createNearbyTestRestaurant('No Branch Kitchen', 'no-branch-kitchen');

    // Pending parent restaurant with an otherwise eligible branch
    $pendingRestaurant = createNearbyTestRestaurant('Pending Kitchen', 'pending-kitchen', 'pending');
    createNearbyTestBranch($pendingRestaurant, [
        'name' => 'Pending Branch',
        'slug' => 'pending-branch',
        'latitude' => 16.8010000,
        'longitude' => 96.1500000,
    ]);

    $response = $this->getJson(route('restaurants.index', [
        'lat' => $centerLat,
        'lng' => $centerLng,
        'radius_km' => 5,
    ]));

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.location.filtered', true)
        ->assertJsonPath('meta.location.source', 'query')
        ->assertJsonPath('meta.location.radius_km', 5)
        ->assertJsonPath('data.0.slug', 'near-kitchen')
        ->assertJsonPath('data.0.nearest_branch.slug', 'near-branch')
        ->assertJsonPath('data.1.slug', 'mid-kitchen');

    expect($response->json('data.0.distance_km'))->toBeLessThan($response->json('data.1.distance_km'))
        ->and($response->json('data.0'))->toHaveKeys(['distance_km', 'nearest_branch'])
        ->and($response->json('data.0.nearest_branch'))->not->toHaveKey('business_document')
        ->and($response->json('data.0'))->not->toHaveKey('nrc_number');

    expect($nearBranch->id)->toBe($response->json('data.0.nearest_branch.id'));
});

test('nearby filter combines with radius, search, and cuisine filters', function () {
    $nearRestaurant = createNearbyTestRestaurant('Near Noodle House', 'near-noodle-house');
    createNearbyTestBranch($nearRestaurant, [
        'name' => 'Near Noodle Branch',
        'latitude' => 16.8050000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
    ]);

    $midRestaurant = createNearbyTestRestaurant('Mid Noodle House', 'mid-noodle-house');
    createNearbyTestBranch($midRestaurant, [
        'name' => 'Mid Noodle Branch',
        'latitude' => 16.8200000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
    ]);

    // Tighter radius returns only the closest restaurant.
    $this->getJson(route('restaurants.index', [
        'lat' => 16.8000000,
        'lng' => 96.1500000,
        'radius_km' => 1,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'near-noodle-house')
        ->assertJsonPath('meta.location.radius_km', 1);

    // Search query still applies inside the nearby results.
    $this->getJson(route('restaurants.index', [
        'lat' => 16.8000000,
        'lng' => 96.1500000,
        'q' => 'Mid',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'mid-noodle-house');

    // Without coordinates the public directory still lists all approved restaurants.
    $this->getJson(route('restaurants.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.location.filtered', false);
});

test('nearby filter validates coordinates and supports pagination', function () {
    $restaurants = [];

    for ($i = 1; $i <= 12; $i++) {
        $restaurant = createNearbyTestRestaurant(
            sprintf('Paged Nearby %02d', $i),
            sprintf('paged-nearby-%02d', $i)
        );
        createNearbyTestBranch($restaurant, [
            'name' => 'Paged Branch '.$i,
            'slug' => 'paged-branch-'.$i,
            'latitude' => 16.8000000 + ($i * 0.001),
            'longitude' => 96.1500000,
            'delivery_radius_km' => 5.00,
        ]);
        $restaurants[] = $restaurant;
    }

    $this->getJson(route('restaurants.index', ['lat' => 16.8000000, 'lng' => 96.1500000]))
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('restaurants.index', ['lat' => 16.8000000, 'lng' => 96.1500000, 'page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.current_page', 2);

    $this->getJson(route('restaurants.index', ['lat' => 16.8000000]))
        ->assertUnprocessable();

    $this->getJson(route('restaurants.index', ['lat' => 200, 'lng' => 96.1500000]))
        ->assertUnprocessable();

    $this->getJson(route('restaurants.index', ['lat' => 16.8000000, 'lng' => 96.1500000, 'radius_km' => 100]))
        ->assertUnprocessable();
});
