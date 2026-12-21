<?php

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('migrates all business growth tables and seeds growth permissions cleanly', function () {
    $this->seed(RolePermissionSeeder::class);

    foreach ([
        'business_partners',
        'promotional_campaigns',
        'campaign_participants',
        'campaign_vouchers',
        'campaign_daily_statistics',
        'advertising_packages',
        'advertising_placements',
        'advertisements',
        'advertisement_invoices',
        'advertisement_events',
        'collaborations',
        'collaboration_participants',
        'collaboration_proposals',
        'collaboration_agreements',
        'collaboration_agreement_versions',
        'collaboration_acceptances',
        'sponsorship_packages',
        'sponsorships',
        'sponsorship_contributions',
        'sponsorship_invoices',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table {$table} to exist.");
    }

    expect(Permission::where('slug', 'advertisements.approve')->exists())->toBeTrue()
        ->and(Permission::where('slug', 'collaborations.accept_agreements')->exists())->toBeTrue()
        ->and(Permission::where('slug', 'sponsorships.verify_payment')->exists())->toBeTrue()
        ->and(Permission::where('slug', 'campaigns.activate')->exists())->toBeTrue();

    $admin = Role::where('slug', 'admin')->firstOrFail();
    $restaurant = Role::where('slug', 'restaurant')->firstOrFail();

    expect($admin->permissions()->where('slug', 'advertisements.approve')->exists())->toBeTrue()
        ->and($restaurant->permissions()->where('slug', 'advertisements.approve')->exists())->toBeFalse()
        ->and($restaurant->permissions()->where('slug', 'collaborations.accept_agreements')->exists())->toBeTrue();
});
