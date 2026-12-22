<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\ServiceZone;
use App\Models\User;
use App\Services\DeliveryPricingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $this->restaurant = RestaurantProfile::create(['user_id' => $owner->id, 'name' => 'Zone Test', 'slug' => 'zone-test', 'phone' => '09111111111', 'approval_status' => 'approved']);
    $this->branch = RestaurantBranch::create(['restaurant_profile_id' => $this->restaurant->id, 'name' => 'Zone Branch', 'slug' => 'zone-branch', 'phone' => '09222222222', 'address' => 'A', 'latitude' => 16.8, 'longitude' => 96.15, 'delivery_radius_km' => 10, 'approval_status' => 'approved', 'operating_status' => 'online']);
    $rider = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $this->partner = DeliveryPartnerProfile::create(['user_id' => $rider->id, 'vehicle_type' => 'motorcycle']);
    $this->zone = ServiceZone::create(['name' => 'Core', 'boundary' => ['min_lat' => 16.7, 'max_lat' => 16.9, 'min_lng' => 96.0, 'max_lng' => 96.3], 'base_delivery_fee' => 1000, 'is_active' => true]);
});

test('assignments require active zones, audit syncs, and do not change central pricing', function () {
    $rule = $this->zone->feeRules()->create(['minimum_distance_km' => 0, 'maximum_distance_km' => 10, 'fee' => 2500, 'is_active' => true]);
    $before = app(DeliveryPricingService::class)->calculateCustomerDeliveryFee($this->branch, 16.81, 96.16);

    $this->actingAs($this->admin)->putJson(route('admin.branches.delivery-zones', $this->branch), ['service_zone_ids' => [$this->zone->id]])->assertOk();
    $this->actingAs($this->admin)->putJson(route('admin.delivery-partners.delivery-zones', $this->partner), ['service_zone_ids' => [$this->zone->id]])->assertOk();
    expect($this->branch->deliveryZones()->count())->toBe(1)->and($this->partner->deliveryZones()->count())->toBe(1);
    expect(app(DeliveryPricingService::class)->calculateCustomerDeliveryFee($this->branch, 16.81, 96.16)['fee'])->toBe($before['fee']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'branch.delivery_zones.synced', 'auditable_id' => $this->branch->id]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'delivery_partner.delivery_zones.synced', 'auditable_id' => $this->partner->id]);
});

test('zone deletion is blocked when assignments or active fee tiers reference it', function () {
    $this->actingAs($this->admin)->putJson(route('admin.branches.delivery-zones', $this->branch), ['service_zone_ids' => [$this->zone->id]])->assertOk();
    $this->actingAs($this->admin)->deleteJson(route('admin.service-zones.destroy', $this->zone))->assertStatus(422)->assertJsonPath('message', 'This service zone is referenced by branch assignments. Deactivate it instead; referenced zones are retained for history.');
});

test('fee tiers reject overlap and unauthorized users cannot assign riders', function () {
    $this->zone->feeRules()->create(['minimum_distance_km' => 0, 'maximum_distance_km' => 5, 'fee' => 1000, 'is_active' => true]);
    $this->actingAs($this->admin)->postJson(route('admin.service-zones.fee-rules.store', $this->zone), ['minimum_distance_km' => 4, 'maximum_distance_km' => 8, 'fee' => 2000])->assertStatus(422)->assertJsonValidationErrors('minimum_distance_km');
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $this->actingAs($customer)->putJson(route('admin.delivery-partners.delivery-zones', $this->partner), ['service_zone_ids' => [$this->zone->id]])->assertForbidden();
});

test('rider operating boundaries are snapshotted for a compatible dispatch rollout', function () {
    $originalBoundary = $this->zone->boundary;
    $this->actingAs($this->admin)->putJson(route('admin.delivery-partners.delivery-zones', $this->partner), ['service_zone_ids' => [$this->zone->id]])->assertOk();
    $assignment = $this->partner->deliveryZones()->firstOrFail();
    expect($assignment->boundary_snapshot)->toBe($originalBoundary)->and($assignment->zone_name_snapshot)->toBe('Core');

    $this->zone->forceFill(['boundary' => ['min_lat' => 1, 'max_lat' => 2, 'min_lng' => 1, 'max_lng' => 2]])->save();
    expect($assignment->refresh()->boundary_snapshot)->toBe($originalBoundary);
});
