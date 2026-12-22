<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('renders table and grid view toggles across admin record pages and enforces permissions', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    foreach ([
        route('admin.restaurants.index'),
        route('admin.delivery-partners.index'),
        route('admin.branches.index'),
        route('admin.subscriptions.index'),
    ] as $url) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee("setViewMode('table')", false)
            ->assertSee("setViewMode('grid')", false)
            ->assertSee("viewMode === 'grid'", false);

        $this->actingAs($customer)
            ->get($url)
            ->assertForbidden();
    }
});

it('allows restaurant owner to upload logo with validation and exposes logo_url and avatar_url in admin lists', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $riderUser = User::factory()->create([
        'role_id' => Role::where('slug', 'delivery_partner')->value('id'),
        'avatar' => 'avatars/rider-1.jpg',
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Logo Kitchen',
        'slug' => 'logo-kitchen',
        'phone' => '09111222777',
        'approval_status' => 'approved',
    ]);

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'logo-kitchen-main',
        'phone' => '09111222778',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    DeliveryPartnerProfile::create([
        'user_id' => $riderUser->id,
        'vehicle_type' => 'motorbike',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $plan = SubscriptionPlan::create([
        'name' => 'Growth',
        'slug' => 'growth',
        'price' => 30000,
        'commission_rate' => 12,
        'billing_cycle' => 'monthly',
        'max_branches' => 3,
        'is_active' => true,
    ]);

    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 3,
        'commission_rate_snapshot' => 12,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    // Admin cannot bypass ownership on restaurant media upload
    $this->actingAs($admin)
        ->postJson(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])
        ->assertForbidden();

    // Non-image upload is rejected
    $this->actingAs($owner)
        ->postJson(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->create('bad.pdf', 100, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('logo');

    // Valid image upload succeeds and appears in admin restaurants list
    $this->actingAs($owner)
        ->postJson(route('restaurant.profile.media.update'), [
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])
        ->assertOk();

    $restaurantsRes = $this->actingAs($admin)
        ->getJson(route('admin.restaurants.index'))
        ->assertOk();
    expect($restaurantsRes->json('data.0.logo_url'))->not->toBeNull();

    $ridersRes = $this->actingAs($admin)
        ->getJson(route('admin.delivery-partners.index'))
        ->assertOk();
    expect($ridersRes->json('data.0.avatar_url'))->not->toBeNull();
});
