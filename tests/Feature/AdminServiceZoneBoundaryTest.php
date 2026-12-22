<?php

use App\Models\Role;
use App\Models\ServiceZone;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function createServiceZoneAdmin(): array
{
    test()->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    return [
        'admin' => User::factory()->create(['role_id' => $adminRole->id]),
        'customer' => User::factory()->create(['role_id' => $customerRole->id]),
    ];
}

test('admin can create and update service zones using polygon, circle, rectangle, and legacy vertex arrays', function () {
    $ctx = createServiceZoneAdmin();

    // HTML view renders visual map editor
    $this->actingAs($ctx['admin'])
        ->get(route('admin.service-zones.index'))
        ->assertOk()
        ->assertSee('zoneBoundaryMap')
        ->assertSee('Boundary Type:');

    // 1. GeoJSON Polygon ([lng, lat] closed ring)
    $polyRes = $this->actingAs($ctx['admin'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Downtown Polygon',
            'base_delivery_fee' => 1500,
            'is_active' => true,
            'boundary' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [96.14, 16.78],
                    [96.17, 16.78],
                    [96.17, 16.81],
                    [96.14, 16.81],
                    [96.14, 16.78],
                ]],
            ],
        ])
        ->assertCreated();

    $zoneId = $polyRes->json('data.id');

    // 2. Update to Circle
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.service-zones.update', $zoneId), [
            'name' => 'Downtown Circle',
            'boundary' => [
                'center_lat' => 16.805,
                'center_lng' => 96.15,
                'radius_km' => 6.5,
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.boundary.radius_km', 6.5);

    // 3. Update to Rectangle / Bounding Box
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.service-zones.update', $zoneId), [
            'boundary' => [
                'min_lat' => 16.77,
                'max_lat' => 16.84,
                'min_lng' => 96.12,
                'max_lng' => 96.19,
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.boundary.min_lat', 16.77);

    // 4. Backward compatibility: legacy vertex array
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Legacy Vertex Zone',
            'base_delivery_fee' => 1200,
            'boundary' => [
                ['lat' => 16.80, 'lng' => 96.14],
                ['lat' => 16.82, 'lng' => 96.16],
                ['lat' => 16.80, 'lng' => 96.18],
            ],
        ])
        ->assertCreated();
});

test('service zone boundary validation rejects invalid polygon, circle, and rectangle payloads', function () {
    $ctx = createServiceZoneAdmin();

    // Polygon with < 3 vertices
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Bad Poly',
            'base_delivery_fee' => 1000,
            'boundary' => [
                'type' => 'Polygon',
                'coordinates' => [[[96.14, 16.78], [96.15, 16.79]]],
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('boundary');

    // Circle with zero/negative radius
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Bad Circle',
            'base_delivery_fee' => 1000,
            'boundary' => [
                'center_lat' => 16.805,
                'center_lng' => 96.15,
                'radius_km' => 0,
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('boundary');

    // Rectangle with inverted min/max
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Bad Rect',
            'base_delivery_fee' => 1000,
            'boundary' => [
                'min_lat' => 16.90,
                'max_lat' => 16.80,
                'min_lng' => 96.10,
                'max_lng' => 96.20,
            ],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('boundary');

    // Unauthorized customer blocked
    $this->actingAs($ctx['customer'])
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Unauth Zone',
            'base_delivery_fee' => 1000,
            'boundary' => ['center_lat' => 16.8, 'center_lng' => 96.15, 'radius_km' => 3],
        ])
        ->assertForbidden();
});
