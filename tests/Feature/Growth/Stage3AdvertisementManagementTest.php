<?php

use App\Models\Advertisement;
use App\Models\AdvertisementInvoice;
use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('enforces paid ad approval + payment verification, placement capacity, house ads, and ledger posting', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Ad Kitchen',
        'slug' => 'ad-kitchen',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    $placementId = $this->actingAs($admin)
        ->postJson(route('admin.growth.advertising-placements.store'), [
            'name' => 'Homepage Hero',
            'code' => 'homepage_hero',
            'max_concurrent_ads' => 1,
            'display_order' => 1,
        ])
        ->assertCreated()
        ->json('data.id');

    $packageId = $this->actingAs($admin)
        ->postJson(route('admin.growth.advertising-packages.store'), [
            'name' => 'Homepage Banner 7d',
            'price' => 30000,
            'duration_days' => 7,
            'placement_eligibility' => ['homepage_hero'],
        ])
        ->assertCreated()
        ->json('data.id');

    // Create paid ad -> invoice created, publication awaits payment
    $adRes = $this->actingAs($admin)
        ->postJson(route('admin.growth.advertisements.store'), [
            'name' => 'Thingyan Hero Banner',
            'advertiser_type' => 'restaurant',
            'restaurant_profile_id' => $restaurant->id,
            'advertising_package_id' => $packageId,
            'advertising_placement_id' => $placementId,
            'ad_type' => 'homepage_banner',
            'title' => '20% Off All Bowls',
            'destination_url' => 'https://apexsynergy.test/restaurants/ad-kitchen',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'ends_at' => now()->addDays(7)->toDateTimeString(),
        ])
        ->assertCreated()
        ->assertJsonPath('data.payment_status', Advertisement::PAYMENT_UNPAID);

    $adId = $adRes->json('data.id');
    $invoiceId = $adRes->json('data.invoice.id');

    // Approve before payment -> stays awaiting_payment and NOT eligible to display
    $this->actingAs($admin)
        ->patchJson(route('admin.growth.advertisements.review', $adId), ['action' => 'approve'])
        ->assertOk()
        ->assertJsonPath('data.approval_status', Advertisement::APPROVAL_APPROVED)
        ->assertJsonPath('data.publication_status', Advertisement::PUB_AWAITING_PAYMENT);

    expect(Advertisement::findOrFail($adId)->isEligibleToDisplay())->toBeFalse();

    // Verify invoice payment -> activates ad and posts TYPE_ADVERTISEMENT_FEE
    $this->actingAs($admin)
        ->patchJson(route('admin.growth.advertisement-invoices.pay', $invoiceId), [
            'payment_method' => 'kbzpay',
            'payment_reference' => 'KBZ-AD-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', AdvertisementInvoice::STATUS_PAID);

    expect(Advertisement::findOrFail($adId)->isEligibleToDisplay())->toBeTrue();

    $tx = FinancialTransaction::where('idempotency_key', 'ad_invoice:'.$invoiceId.':paid')->first();
    expect($tx)->not->toBeNull()
        ->and($tx->transaction_type)->toBe(FinancialTransaction::TYPE_ADVERTISEMENT_FEE)
        ->and((float) $tx->amount)->toBe(30000.0);

    // Overbooking the same placement (max_concurrent_ads = 1) must fail with 422
    $this->actingAs($admin)
        ->postJson(route('admin.growth.advertisements.store'), [
            'name' => 'Conflicting House Ad',
            'advertiser_type' => 'platform',
            'advertising_placement_id' => $placementId,
            'ad_type' => 'house_advertisement',
            'is_house_ad' => true,
            'title' => 'House Promo',
            'starts_at' => now()->toDateTimeString(),
            'ends_at' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertStatus(422);
});
