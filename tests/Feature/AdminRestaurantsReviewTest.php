<?php

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;

test('admin can realtime search and filter restaurants with live status counts', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);

    $ownerA = User::factory()->create([
        'role_id' => $restaurantRole->id,
        'name' => 'Aung Kyaw',
        'email' => 'aungkyaw@example.test',
        'phone' => '09111111111',
    ]);
    $ownerB = User::factory()->create([
        'role_id' => $restaurantRole->id,
        'name' => 'Su Su',
        'email' => 'susu@example.test',
        'phone' => '09222222222',
    ]);

    RestaurantProfile::create([
        'user_id' => $ownerA->id,
        'name' => 'Golden Bowl Noodle House',
        'slug' => 'golden-bowl-noodle-house',
        'phone' => '09500000001',
        'email' => 'golden@example.test',
        'nrc_number' => '12/KaMaYa(N)100001',
        'approval_status' => 'approved',
    ]);

    RestaurantProfile::create([
        'user_id' => $ownerB->id,
        'name' => 'River Breeze Tea Room',
        'slug' => 'river-breeze-tea-room',
        'phone' => '09500000002',
        'email' => 'river@example.test',
        'nrc_number' => '12/BaHaNa(N)200002',
        'approval_status' => 'pending',
    ]);

    // Search by owner name
    $resByOwner = $this->actingAs($admin)
        ->getJson(route('admin.restaurants.index', ['q' => 'Aung Kyaw']))
        ->assertOk();

    expect($resByOwner->json('meta.total'))->toBe(1)
        ->and($resByOwner->json('data.0.name'))->toBe('Golden Bowl Noodle House')
        ->and($resByOwner->json('counts.all'))->toBe(1)
        ->and($resByOwner->json('counts.approved'))->toBe(1)
        ->and($resByOwner->json('counts.pending'))->toBe(0);

    // Filter by approval status
    $resPending = $this->actingAs($admin)
        ->getJson(route('admin.restaurants.index', ['approval_status' => 'pending']))
        ->assertOk();

    expect($resPending->json('meta.total'))->toBe(1)
        ->and($resPending->json('data.0.name'))->toBe('River Breeze Tea Room')
        ->and($resPending->json('counts.all'))->toBe(2)
        ->and($resPending->json('counts.pending'))->toBe(1)
        ->and($resPending->json('counts.approved'))->toBe(1);
});

test('admin can review restaurant information read-only and view documents, while editing is unavailable', function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $restaurantRole->id, 'name' => 'Owner One']);

    Storage::disk('local')->put('documents/restaurants/nrc/front.jpg', 'fake-image-bytes');

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Saffron Corner Kitchen',
        'slug' => 'saffron-corner-kitchen',
        'description' => 'Fragrant rice dishes and house curries.',
        'phone' => '09500000003',
        'email' => 'saffron@example.test',
        'nrc_number' => '12/DaGaTa(N)300003',
        'nrc_front_image' => 'documents/restaurants/nrc/front.jpg',
        'approval_status' => 'pending',
    ]);

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Saffron Downtown',
        'slug' => 'saffron-downtown',
        'phone' => '09500000033',
        'address' => '123 Main Road',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8260000,
        'longitude' => 96.1310000,
        'is_main' => true,
        'approval_status' => 'pending',
        'operating_status' => 'offline',
    ]);

    // HTML read-only review page
    $this->actingAs($admin)
        ->get(route('admin.restaurants.show', $restaurant))
        ->assertOk()
        ->assertSee('Read-only Restaurant Information')
        ->assertSee('Saffron Corner Kitchen');

    // JSON read-only review payload
    $detail = $this->actingAs($admin)
        ->getJson(route('admin.restaurants.show', $restaurant))
        ->assertOk();

    expect($detail->json('data.read_only'))->toBeTrue()
        ->and($detail->json('data.name'))->toBe('Saffron Corner Kitchen')
        ->and($detail->json('data.nrc_number'))->toBe('12/DaGaTa(N)300003')
        ->and($detail->json('data.documents.nrc_front.exists'))->toBeTrue()
        ->and($detail->json('data.branches.0.name'))->toBe('Saffron Downtown');

    // Authorized document preview
    $this->actingAs($admin)
        ->get(route('admin.restaurants.document', ['restaurant' => $restaurant->id, 'type' => 'nrc_front']))
        ->assertOk();

    // Non-admin cannot view review page or documents
    $this->actingAs($customer)
        ->get(route('admin.restaurants.show', $restaurant))
        ->assertForbidden();

    $this->actingAs($customer)
        ->get(route('admin.restaurants.document', ['restaurant' => $restaurant->id, 'type' => 'nrc_front']))
        ->assertForbidden();

    // No PUT/PATCH restaurant profile editing endpoint exists
    $this->actingAs($admin)
        ->putJson("/admin/restaurants/{$restaurant->id}", ['name' => 'Hacked Name'])
        ->assertStatus(405);
});
