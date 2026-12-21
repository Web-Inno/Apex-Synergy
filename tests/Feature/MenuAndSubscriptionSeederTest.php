<?php

use App\Models\BranchMenuItem;
use App\Models\CuisineCategory;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\RestaurantBranch;
use App\Models\RestaurantHour;
use App\Models\RestaurantProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;

test('batch 1 menu, cuisine, branch hours, and override relationships work', function () {
    $owner = User::factory()->create();

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Downtown Branch',
        'slug' => 'golden-bowl-downtown',
        'phone' => '09500111222',
        'address' => 'Downtown Yangon',
        'latitude' => 16.7740000,
        'longitude' => 96.1580000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    RestaurantHour::create([
        'restaurant_branch_id' => $branch->id,
        'day_of_week' => 1,
        'opening_time' => '09:00:00',
        'closing_time' => '21:00:00',
        'is_closed' => false,
        'ends_next_day' => false,
    ]);

    $cuisine = CuisineCategory::create([
        'name' => 'Myanmar',
        'slug' => 'myanmar',
    ]);
    $restaurant->cuisineCategories()->attach($cuisine->id);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Noodles',
        'sort_order' => 1,
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Shan Noodles',
        'base_price' => 4500.00,
        'preparation_time' => 15,
        'is_available' => true,
        'is_featured' => true,
    ]);

    $variant = MenuItemVariant::create([
        'menu_item_id' => $item->id,
        'name' => 'Large',
        'price' => 6000.00,
    ]);

    $override = BranchMenuItem::create([
        'restaurant_branch_id' => $branch->id,
        'menu_item_id' => $item->id,
        'is_available' => false,
        'price_override' => 5000.00,
    ]);

    expect($restaurant->cuisineCategories()->pluck('slug')->all())->toBe(['myanmar'])
        ->and($cuisine->restaurants()->pluck('slug')->all())->toBe(['golden-bowl'])
        ->and($restaurant->menuCategories)->toHaveCount(1)
        ->and($restaurant->menuItems)->toHaveCount(1)
        ->and($category->items)->toHaveCount(1)
        ->and($item->variants()->pluck('id')->all())->toBe([$variant->id])
        ->and($branch->hours)->toHaveCount(1)
        ->and($branch->menuOverrides()->pluck('id')->all())->toBe([$override->id])
        ->and($override->is_available)->toBeFalse()
        ->and((float) $override->price_override)->toBe(5000.0);
});

test('subscription plan seeder is idempotent and seeds starter, growth, and pro plans', function () {
    $this->seed(SubscriptionPlanSeeder::class);
    $this->seed(SubscriptionPlanSeeder::class);

    $plans = SubscriptionPlan::orderBy('max_branches')->get();

    expect($plans)->toHaveCount(3)
        ->and($plans->pluck('slug')->all())->toBe(['starter', 'growth', 'pro'])
        ->and($plans->pluck('max_branches')->all())->toBe([1, 3, 10]);
});
