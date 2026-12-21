<?php

use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\User;

test('delivery prune command deletes only expired breadcrumbs', function () {
    $biker = User::factory()->create();
    $partner = DeliveryPartnerProfile::create([
        'user_id' => $biker->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
    ]);

    $old = DeliveryLocation::create([
        'delivery_partner_profile_id' => $partner->id,
        'tracking_code' => 'TRK-OLD',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'recorded_at' => now()->subDays(20),
    ]);

    $recent = DeliveryLocation::create([
        'delivery_partner_profile_id' => $partner->id,
        'tracking_code' => 'TRK-RECENT',
        'latitude' => 16.81,
        'longitude' => 96.16,
        'recorded_at' => now()->subDays(2),
    ]);

    $this->artisan('delivery:prune-locations', ['--days' => 14])
        ->assertSuccessful();

    expect(DeliveryLocation::whereKey($old->id)->exists())->toBeFalse()
        ->and(DeliveryLocation::whereKey($recent->id)->exists())->toBeTrue();
});
