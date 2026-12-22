<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('lets settlement managers search restaurant and rider recipients without entering IDs', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $restaurantOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id'), 'name' => 'Aye Owner']);
    $riderUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id'), 'name' => 'Ko Rider']);

    $restaurant = RestaurantProfile::create([
        'user_id' => $restaurantOwner->id,
        'name' => 'Golden Spoon Kitchen',
        'slug' => 'golden-spoon',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);
    $rider = DeliveryPartnerProfile::create([
        'user_id' => $riderUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.settlements.recipients.search', ['type' => 'restaurant', 'q' => 'Spoon']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $restaurant->id)
        ->assertJsonPath('data.0.label', 'Golden Spoon Kitchen');

    $this->actingAs($admin)
        ->getJson(route('admin.settlements.recipients.search', ['type' => 'delivery_partner', 'q' => 'Ko Rider']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $rider->id)
        ->assertJsonPath('data.0.label', 'Ko Rider');
});

it('does not expose settlement recipients to users without settlement management permission', function () {
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $this->actingAs($customer)
        ->getJson(route('admin.settlements.recipients.search', ['type' => 'restaurant']))
        ->assertForbidden();
});
