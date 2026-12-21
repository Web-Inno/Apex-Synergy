<?php

use App\Models\CustomerAddress;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('validates and stores customer address location metadata, accuracy, and geocoding fallback', function () {
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $other = User::factory()->create(['role_id' => $customerRole->id]);

    $res = $this->actingAs($customer)
        ->postJson(route('addresses.store'), [
            'label' => 'Home',
            'recipient_name' => 'Kyaw Kyaw',
            'contact_phone' => '09111222333',
            'address_line' => '123 Pyay Road',
            'city' => 'Yangon',
            'township' => 'Kamayut',
            'state_region' => 'Yangon Region',
            'landmark' => 'Near Hledan Center',
            'latitude' => 16.8265,
            'longitude' => 96.1302,
            'location_accuracy' => 18.50,
            'location_source' => 'gps',
        ])
        ->assertCreated()
        ->assertJsonPath('data.location_source', 'gps')
        ->assertJsonPath('data.landmark', 'Near Hledan Center');

    $address = CustomerAddress::findOrFail($res->json('data.id'));
    expect($address->verified_at)->not->toBeNull()
        ->and((float) $address->location_accuracy)->toBe(18.5);

    // Rejects invalid coordinates and invalid location_source
    $this->actingAs($customer)
        ->postJson(route('addresses.store'), [
            'recipient_name' => 'Bad Coords',
            'contact_phone' => '09111222333',
            'address_line' => 'Nowhere',
            'city' => 'Yangon',
            'latitude' => 95.0,
            'longitude' => 96.13,
            'location_source' => 'invalid_source',
        ])
        ->assertStatus(422);

    // Other user cannot update customer's address
    $this->actingAs($other)
        ->patchJson(route('addresses.update', $address), ['label' => 'Office'])
        ->assertForbidden();

    // Geocoding search & reverse fallback gracefully when HTTP fails
    Http::fake(['*' => Http::response([], 503)]);

    $this->getJson(route('location.geocode.search', ['q' => 'Hledan']))
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('fallback_available', true);

    $this->getJson(route('location.geocode.reverse', ['lat' => 16.8265, 'lng' => 96.1302]))
        ->assertOk()
        ->assertJsonPath('data', null)
        ->assertJsonPath('fallback_available', true);
});
