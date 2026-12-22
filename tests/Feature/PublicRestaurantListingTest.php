<?php

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RestaurantProfileSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

test('public restaurant listing returns only approved profiles paginated at 10 per page without sensitive fields', function () {
    $this->seed(SubscriptionPlanSeeder::class);
    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    $approvedSlugs = [];

    for ($i = 1; $i <= 12; $i++) {
        $owner = User::factory()->create();
        $slug = sprintf('approved-restaurant-%02d', $i);
        $approvedSlugs[] = $slug;

        $profile = RestaurantProfile::create([
            'user_id' => $owner->id,
            'name' => sprintf('Approved Restaurant %02d', $i),
            'slug' => $slug,
            'description' => 'Sample approved description',
            'logo' => "logos/rest-{$i}.png",
            'cover_image' => "covers/rest-{$i}.png",
            'phone' => sprintf('09123456%03d', $i),
            'email' => "rest{$i}@example.test",
            'nrc_number' => sprintf('12/LaMaNa(N)%06d', $i),
            'nrc_front_image' => "documents/restaurants/nrc/front-{$i}.jpg",
            'nrc_back_image' => "documents/restaurants/nrc/back-{$i}.jpg",
            'business_document' => "documents/restaurants/business/doc-{$i}.pdf",
            'commission_rate' => 15.00,
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);

        RestaurantSubscription::create([
            'restaurant_profile_id' => $profile->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'max_branches_snapshot' => $plan->max_branches,
            'max_menu_items_snapshot' => $plan->max_menu_items,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        RestaurantBranch::create([
            'restaurant_profile_id' => $profile->id,
            'name' => 'Main',
            'slug' => $slug.'-main',
            'phone' => sprintf('09123456%03d', $i),
            'address' => 'Yangon',
            'latitude' => 16.805,
            'longitude' => 96.150,
            'delivery_radius_km' => 5.0,
            'approval_status' => 'approved',
            'operating_status' => 'online',
            'location_verification_status' => 'verified',
        ]);
    }

    foreach (['pending', 'rejected', 'suspended'] as $status) {
        $owner = User::factory()->create();

        RestaurantProfile::create([
            'user_id' => $owner->id,
            'name' => ucfirst($status).' Restaurant',
            'slug' => $status.'-restaurant',
            'phone' => '09999000'.random_int(100, 999),
            'approval_status' => $status,
        ]);
    }

    $page1 = $this->getJson(route('restaurants.index'));

    $page1->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 10)
        ->assertJsonStructure([
            'data' => [
                ['id', 'name', 'slug', 'description', 'logo', 'cover_image', 'phone', 'email'],
            ],
            'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
            'links' => ['first', 'last', 'prev', 'next'],
        ]);

    $firstItem = $page1->json('data.0');
    expect(array_keys($firstItem))->toBe([
        'id',
        'name',
        'slug',
        'description',
        'logo',
        'cover_image',
        'phone',
        'email',
        'approval_status',
    ]);

    foreach ([
        'user_id',
        'nrc_number',
        'nrc_front_image',
        'nrc_back_image',
        'business_document',
        'commission_rate',
        'approved_by',
        'approved_at',
    ] as $forbiddenKey) {
        expect($firstItem)->not->toHaveKey($forbiddenKey);
    }

    $page2 = $this->getJson(route('restaurants.index', ['page' => 2]));

    $page2->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.from', 11)
        ->assertJsonPath('meta.to', 12);

    $returnedSlugs = array_merge(
        array_column($page1->json('data'), 'slug'),
        array_column($page2->json('data'), 'slug')
    );

    expect($returnedSlugs)->toBe($approvedSlugs)
        ->and($returnedSlugs)->not->toContain('pending-restaurant', 'rejected-restaurant', 'suspended-restaurant');
});

test('public restaurant listing handles empty result set cleanly', function () {
    $response = $this->getJson(route('restaurants.index'));

    $response->assertOk()
        ->assertJson([
            'data' => [],
            'meta' => [
                'current_page' => 1,
                'per_page' => 10,
                'total' => 0,
                'last_page' => 1,
                'from' => null,
                'to' => null,
            ],
        ]);
});

test('restaurant profile seeder is idempotent and seeds approved fictional directory profiles without documents', function () {
    $this->seed(RestaurantProfileSeeder::class);
    $this->seed(RestaurantProfileSeeder::class);

    $profiles = RestaurantProfile::with('user.role')->get();

    expect($profiles)->toHaveCount(12)
        ->and($profiles->every(fn (RestaurantProfile $p) => $p->approval_status === 'approved'))->toBeTrue()
        ->and($profiles->every(fn (RestaurantProfile $p) => $p->nrc_number === null && $p->nrc_front_image === null && $p->nrc_back_image === null && $p->business_document === null))->toBeTrue()
        ->and($profiles->every(fn (RestaurantProfile $p) => $p->user->hasRole('restaurant')))->toBeTrue();
});
