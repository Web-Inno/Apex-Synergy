<?php

use App\Models\CuisineCategory;
use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use Database\Seeders\DemoDataSeeder;

test('demo data seeder builds full discovery and ordering workflow idempotently', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(CuisineCategory::count())->toBe(6)
        ->and(RestaurantBranch::where('approval_status', 'approved')->where('operating_status', 'online')->count())->toBe(3)
        ->and(RestaurantSubscription::where('status', 'active')->count())->toBe(3)
        ->and(MenuCategory::count())->toBe(4)
        ->and(MenuItem::count())->toBe(6)
        ->and(MenuItemVariant::count())->toBe(4)
        ->and(CustomerAddress::whereNotNull('latitude')->whereNotNull('longitude')->count())->toBe(1)
        ->and(DeliveryPartnerProfile::where('verification_status', 'approved')->count())->toBe(1)
        ->and(Order::where('order_number', 'ORD-DEMO-000001')->exists())->toBeTrue()
        ->and(Delivery::where('tracking_token', 'TRK-DEMO-000001')->exists())->toBeTrue()
        ->and(DeliveryLocation::where('tracking_code', 'TRK-DEMO-000001')->count())->toBe(2);

    // Nearby endpoint immediately finds all 3 seeded online branches from the demo customer address
    $this->getJson(route('restaurants.nearby', ['lat' => 16.81, 'lng' => 96.15, 'radius_km' => 5]))
        ->assertOk()
        ->assertJsonPath('meta.count', 3);
});

test('demo data seeder does not run in production environment', function () {
    $originalEnv = app()->environment();
    app()->instance('env', 'production');

    try {
        app(DemoDataSeeder::class)->run();
    } finally {
        app()->instance('env', $originalEnv);
    }

    expect(RestaurantProfile::count())->toBe(0)
        ->and(RestaurantBranch::count())->toBe(0)
        ->and(Order::count())->toBe(0);
});
