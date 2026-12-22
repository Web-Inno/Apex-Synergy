<?php

use App\Models\FinancialTransaction;
use App\Models\Role;
use App\Models\Sponsorship;
use App\Models\SponsorshipContribution;
use App\Models\User;
use App\Services\Sponsorship\SponsorFundingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('separates sponsorship service fees from restricted promotional funding and prevents overspending', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $admin = User::factory()->create(['role_id' => $adminRole->id]);

    $partnerId = $this->actingAs($admin)
        ->postJson(route('admin.growth.business-partners.store'), [
            'name' => 'KBZPay Sponsor',
            'partner_type' => 'digital_wallet',
            'verification_status' => 'verified',
        ])
        ->assertCreated()
        ->json('data.id');

    $packageId = $this->actingAs($admin)
        ->postJson(route('admin.growth.sponsorship-packages.store'), [
            'name' => 'Gold Sponsor',
            'default_contribution' => 300000,
            'benefits' => ['Homepage Banner', 'Sponsored Discounts'],
        ])
        ->assertCreated()
        ->json('data.id');

    $spnRes = $this->actingAs($admin)
        ->postJson(route('admin.growth.sponsorships.store'), [
            'sponsor_type' => 'business_partner',
            'business_partner_id' => $partnerId,
            'sponsorship_package_id' => $packageId,
            'title' => 'Thingyan Gold Sponsorship',
            'sponsorship_type' => 'campaign_sponsorship',
            'agreed_contribution' => 300000,
            'service_fee_amount' => 50000,
            'restricted_funding_amount' => 250000,
            'funding_purpose' => 'customer_discounts',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'ends_at' => now()->addDays(14)->toDateTimeString(),
        ])
        ->assertCreated();

    $spnId = $spnRes->json('data.id');
    $invoiceId = $spnRes->json('data.invoice.id');
    $contributionId = $spnRes->json('data.contributions.0.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.growth.sponsorships.review', $spnId), ['action' => 'approve'])
        ->assertOk()
        ->assertJsonPath('data.status', Sponsorship::STATUS_AWAITING_PAYMENT);

    $this->actingAs($admin)
        ->patchJson(route('admin.growth.sponsorship-invoices.pay', $invoiceId), [
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'BANK-SPN-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.sponsorship.status', Sponsorship::STATUS_ACTIVE);

    $feeTx = FinancialTransaction::where('idempotency_key', 'spn_invoice:'.$invoiceId.':service_fee')->first();
    $fundTx = FinancialTransaction::where('idempotency_key', 'spn_invoice:'.$invoiceId.':restricted_funding')->first();

    expect($feeTx)->not->toBeNull()
        ->and($feeTx->transaction_type)->toBe(FinancialTransaction::TYPE_SPONSORSHIP_FEE)
        ->and((float) $feeTx->amount)->toBe(50000.0)
        ->and($fundTx)->not->toBeNull()
        ->and($fundTx->transaction_type)->toBe(FinancialTransaction::TYPE_SPONSORSHIP_FUNDING)
        ->and((float) $fundTx->amount)->toBe(250000.0);

    // Reserve & consume funding, then verify overspending is blocked
    $funding = app(SponsorFundingService::class);
    $contribution = SponsorshipContribution::findOrFail($contributionId);

    $funding->reserve($contribution, 200000);
    $funding->consume($contribution->refresh(), 200000, true);

    expect($contribution->refresh()->availableAmount())->toBe(50000.0);
    expect(fn () => $funding->reserve($contribution, 60000))->toThrow(InvalidArgumentException::class);
});
