<?php

use App\Models\Collaboration;
use App\Models\CollaborationAgreement;
use App\Models\CollaborationParticipant;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Collaboration\AgreementService;
use App\Services\Finance\CommissionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('enforces versioned agreement acceptance before collaboration activation and applies commission override precedence', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Collab Kitchen',
        'slug' => 'collab-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'commission_rate_override' => 10.00,
        'approval_status' => 'approved',
    ]);

    $partnerId = $this->actingAs($admin)
        ->postJson(route('admin.growth.business-partners.store'), [
            'name' => 'WavePay Digital',
            'partner_type' => 'digital_wallet',
            'verification_status' => 'verified',
        ])
        ->assertCreated()
        ->json('data.id');

    $collabRes = $this->actingAs($admin)
        ->postJson(route('admin.growth.collaborations.store'), [
            'title' => 'WavePay x Collab Kitchen Promo',
            'collaboration_type' => 'shared_discount',
            'commission_rate_override' => 7.00,
            'fixed_fee' => 25000,
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addDays(14)->toDateTimeString(),
            'participants' => [
                ['participant_type' => 'restaurant', 'restaurant_profile_id' => $restaurant->id, 'role' => 'merchant'],
                ['participant_type' => 'business_partner', 'business_partner_id' => $partnerId, 'role' => 'co_partner'],
            ],
        ])
        ->assertCreated();

    $collabId = $collabRes->json('data.id');
    $collab = Collaboration::findOrFail($collabId);

    // Activation before agreement acceptance must fail
    $this->actingAs($admin)
        ->patchJson(route('admin.growth.collaborations.activate', $collab))
        ->assertStatus(422);

    // Publish Agreement v1
    $agreeRes = $this->actingAs($admin)
        ->postJson(route('admin.growth.collaborations.agreements.publish', $collab), [
            'terms_text' => 'Version 1 commercial terms',
            'commission_rate_override' => 7.00,
        ])
        ->assertCreated();

    $agreement = CollaborationAgreement::findOrFail($agreeRes->json('data.id'));
    $restParticipant = CollaborationParticipant::where('collaboration_id', $collab->id)
        ->where('restaurant_profile_id', $restaurant->id)
        ->firstOrFail();

    app(AgreementService::class)->acceptCurrentVersion($agreement, $restParticipant, $owner->id, '127.0.0.1');

    // Now activation succeeds
    $this->actingAs($admin)
        ->patchJson(route('admin.growth.collaborations.activate', $collab))
        ->assertOk()
        ->assertJsonPath('data.status', Collaboration::STATUS_ACTIVE);

    // CommissionService picks up 7.00% collaboration override over 10.00% restaurant override
    $snapshot = app(CommissionService::class)->snapshotForRestaurantOrder($restaurant, 10000);
    expect($snapshot['rate_source'])->toBe('collaboration_override')
        ->and($snapshot['commission_rate'])->toBe(7.0)
        ->and($snapshot['commission_amount'])->toBe(700.0);

    // Material change (v2) moves active collaboration back to agreement_pending until re-accepted
    $this->actingAs($admin)
        ->postJson(route('admin.growth.collaborations.agreements.publish', $collab), [
            'terms_text' => 'Version 2 updated commercial terms',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', CollaborationAgreement::STATUS_PENDING_ACCEPTANCE);

    expect($collab->refresh()->status)->toBe(Collaboration::STATUS_AGREEMENT_PENDING);
});
