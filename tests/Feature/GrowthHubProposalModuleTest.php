<?php

use App\Models\GrowthProposal;
use App\Models\GrowthProposalDocument;
use App\Models\GrowthProposalTrackingToken;
use App\Models\GrowthPublicDisplay;
use App\Models\MmpayCollectionAttempt;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function seedGrowthProposalContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner1 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $owner2 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant1 = RestaurantProfile::create([
        'user_id' => $owner1->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl-gp',
        'phone' => '09111222111',
        'approval_status' => 'approved',
    ]);

    $restaurant2 = RestaurantProfile::create([
        'user_id' => $owner2->id,
        'name' => 'Silver Spoon',
        'slug' => 'silver-spoon-gp',
        'phone' => '09111222222',
        'approval_status' => 'approved',
    ]);

    return compact('admin', 'owner1', 'owner2', 'customer', 'restaurant1', 'restaurant2');
}

test('guest can submit a proposal, track via token without internal notes, and upload revised document preserving versions', function () {
    $ctx = seedGrowthProposalContext();

    // Invalid file type rejected
    $this->postJson(route('growth-proposals.store'), [
        'business_name' => 'Acme Co',
        'contact_name' => 'U Ba',
        'email' => 'uba@acme.test',
        'phone' => '09123456789',
        'proposal_type' => 'sponsorship',
        'title' => 'Thingyan Sponsor',
        'document' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
    ])->assertStatus(422)->assertJsonValidationErrors('document');

    // Oversized (>10MB) rejected
    $this->postJson(route('growth-proposals.store'), [
        'business_name' => 'Acme Co',
        'contact_name' => 'U Ba',
        'email' => 'uba@acme.test',
        'phone' => '09123456789',
        'proposal_type' => 'sponsorship',
        'title' => 'Thingyan Sponsor',
        'document' => UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf'),
    ])->assertStatus(422)->assertJsonValidationErrors('document');

    // Valid PDF submission
    $res = $this->postJson(route('growth-proposals.store'), [
        'business_name' => 'Acme Co',
        'contact_name' => 'U Ba',
        'email' => 'uba@acme.test',
        'phone' => '09123456789',
        'website' => 'https://acme.test',
        'proposal_type' => 'sponsorship',
        'title' => 'Thingyan Sponsor',
        'summary' => 'Main festival sponsorship.',
        'document' => UploadedFile::fake()->create('proposal_v1.pdf', 500, 'application/pdf'),
    ])->assertCreated();

    $ref = $res->json('data.reference_number');
    $trackingUrl = $res->json('tracking_url');
    expect($ref)->toStartWith('GROW-'.now()->format('Y').'-')
        ->and($trackingUrl)->not->toBeEmpty();

    $proposal = GrowthProposal::where('reference_number', $ref)->firstOrFail();
    $doc1 = $proposal->documents()->firstOrFail();
    expect(Storage::disk('local')->exists($doc1->private_file_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($doc1->private_file_path))->toBeFalse();

    // Invalid token -> 404
    $this->getJson(route('growth-proposals.track', ['token' => 'invalid-token-xyz']))->assertNotFound();

    // Valid token works
    $this->getJson($trackingUrl)->assertOk()->assertJsonPath('data.status', 'submitted');

    // Non-admin cannot review
    $this->actingAs($ctx['customer'])
        ->patchJson(route('admin.growth.proposals.review', $proposal), ['status' => 'under_review'])
        ->assertForbidden();

    // Invalid direct jump submitted -> agreement_successful rejected
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.growth.proposals.review', $proposal), ['status' => 'agreement_successful'])
        ->assertStatus(422);

    // Admin moves submitted -> under_review -> information_required with internal note + feedback
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.growth.proposals.review', $proposal), [
            'status' => 'under_review',
            'internal_note' => 'SECRET_INTERNAL_CHECK',
        ])
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.growth.proposals.review', $proposal), [
            'status' => 'information_required',
            'internal_note' => 'SECRET_MARGIN_NOTE',
            'applicant_feedback' => 'Please attach updated company profile.',
        ])
        ->assertOk();

    // Guest tracking exposes applicant_feedback but NEVER internal_note
    $trackPayload = $this->getJson($trackingUrl)->assertOk()->getContent();
    expect($trackPayload)->toContain('Please attach updated company profile.')
        ->not->toContain('SECRET_INTERNAL_CHECK')
        ->not->toContain('SECRET_MARGIN_NOTE');

    // Guest uploads revised DOCX -> v2 created, v1 preserved, status returns to under_review
    $token = basename(parse_url($trackingUrl, PHP_URL_PATH));
    $this->postJson(route('growth-proposals.track.revision', ['token' => $token]), [
        'revision_remarks' => 'Added company profile',
        'document' => UploadedFile::fake()->create(
            'proposal_v2.docx',
            400,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ),
    ])->assertOk()->assertJsonPath('data.status', 'under_review');

    expect(GrowthProposalDocument::where('proposal_id', $proposal->id)->count())->toBe(2);

    // Expired token -> 404
    GrowthProposalTrackingToken::where('proposal_id', $proposal->id)->update(['expires_at' => now()->subMinute()]);
    $this->getJson($trackingUrl)->assertNotFound();
});

test('registered restaurant proposals enforce ownership and private document download', function () {
    $ctx = seedGrowthProposalContext();

    $res = $this->actingAs($ctx['owner1'])
        ->postJson(route('restaurant.proposals.store'), [
            'business_name' => 'Golden Bowl',
            'contact_name' => 'Owner 1',
            'email' => 'owner1@gb.test',
            'phone' => '09111222111',
            'proposal_type' => 'advertisement',
            'title' => 'Homepage Banner Promo',
            'document' => UploadedFile::fake()->create('gb.pdf', 300, 'application/pdf'),
        ])
        ->assertCreated();

    $proposalId = $res->json('data.id');
    $docId = $res->json('data.documents.0.id');

    $this->actingAs($ctx['owner1'])->getJson(route('restaurant.proposals.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($ctx['owner1'])->get(route('restaurant.proposals.documents.download', [$proposalId, $docId]))->assertOk();

    // Cross-restaurant access blocked
    $this->actingAs($ctx['owner2'])->getJson(route('restaurant.proposals.show', $proposalId))->assertForbidden();
    $this->actingAs($ctx['owner2'])->get(route('restaurant.proposals.documents.download', [$proposalId, $docId]))->assertForbidden();
});

test('manual agreement confirmation unlocks scheduled public displays with backend date and toggle enforcement and zero MMQR records', function () {
    $ctx = seedGrowthProposalContext();

    $res = $this->postJson(route('growth-proposals.store'), [
        'business_name' => 'Yoma Brand',
        'contact_name' => 'Daw Mya',
        'email' => 'mya@yoma.test',
        'phone' => '09555666777',
        'proposal_type' => 'advertisement',
        'title' => 'Yoma Noodle Festival',
        'document' => UploadedFile::fake()->create('yoma.pdf', 300, 'application/pdf'),
    ])->assertCreated();

    $proposal = GrowthProposal::where('reference_number', $res->json('data.reference_number'))->firstOrFail();

    // Cannot create public display before agreement_successful
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.growth.displays.store'), [
            'proposal_id' => $proposal->id,
            'display_type' => 'advertisement',
            'title' => 'Yoma Banner',
            'image' => UploadedFile::fake()->image('banner.png', 1200, 400),
            'placement' => GrowthPublicDisplay::PLACEMENT_HOMEPAGE_BANNER,
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addDays(5)->toDateTimeString(),
        ])
        ->assertStatus(422);

    // Move through workflow -> under_review -> accepted_for_negotiation -> negotiating -> confirmAgreement
    $this->actingAs($ctx['admin'])->patchJson(route('admin.growth.proposals.review', $proposal), ['status' => 'under_review'])->assertOk();
    $this->actingAs($ctx['admin'])->patchJson(route('admin.growth.proposals.review', $proposal), ['status' => 'accepted_for_negotiation'])->assertOk();
    $this->actingAs($ctx['admin'])->patchJson(route('admin.growth.proposals.review', $proposal), ['status' => 'negotiating'])->assertOk();

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.growth.proposals.confirm-agreement', $proposal), [
            'agreement_reference' => 'EXT-AGR-2026-01',
            'agreement_summary' => 'Signed offline 14-day homepage banner agreement.',
            'agreed_duration' => '14 days',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'agreement_successful');

    // Create scheduled (future) display -> hidden publicly
    $displayRes = $this->actingAs($ctx['admin'])
        ->postJson(route('admin.growth.displays.store'), [
            'proposal_id' => $proposal->id,
            'display_type' => 'advertisement',
            'title' => 'Yoma Festival Banner',
            'business_name' => 'Yoma Brand',
            'image' => UploadedFile::fake()->image('banner.png', 1200, 400),
            'destination_url' => 'https://yoma.test',
            'placement' => GrowthPublicDisplay::PLACEMENT_HOMEPAGE_BANNER,
            'priority' => 10,
            'starts_at' => now()->addDay()->toDateTimeString(),
            'ends_at' => now()->addDays(15)->toDateTimeString(),
            'is_enabled' => true,
        ])
        ->assertCreated();

    $display = GrowthPublicDisplay::findOrFail($displayRes->json('data.id'));
    expect($display->effectiveStatus())->toBe('scheduled')
        ->and(GrowthPublicDisplay::query()->eligibleForPublic()->count())->toBe(0);

    // Move starts_at to past -> active and visible on homepage
    $display->forceFill(['starts_at' => now()->subHour()])->save();
    expect($display->refresh()->effectiveStatus())->toBe('active')
        ->and(GrowthPublicDisplay::query()->eligibleForPublic()->count())->toBe(1);

    $homeHtml = $this->get(route('home'))->assertOk()->getContent();
    expect($homeHtml)->toContain('Yoma Festival Banner')
        ->not->toContain('EXT-AGR-2026-01')
        ->not->toContain('yoma.pdf');

    // Toggle OFF -> hidden immediately
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.growth.displays.toggle', $display), ['is_enabled' => false])
        ->assertOk();
    expect($display->refresh()->effectiveStatus())->toBe('disabled')
        ->and(GrowthPublicDisplay::query()->eligibleForPublic()->count())->toBe(0);

    // Re-enable when expired -> still expired & hidden
    $display->forceFill(['ends_at' => now()->subMinute()])->save();
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.growth.displays.toggle', $display), ['is_enabled' => true])
        ->assertOk();
    expect($display->refresh()->effectiveStatus())->toBe('expired')
        ->and(GrowthPublicDisplay::query()->eligibleForPublic()->count())->toBe(0);

    // Zero MMQR records created
    expect(MmpayCollectionAttempt::count())->toBe(0);
});
