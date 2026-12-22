<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('renders table and grid view toggles for growth hub advertisements and sponsorships while enforcing permissions', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $this->actingAs($admin)
        ->get(route('admin.growth.analytics'))
        ->assertOk()
        ->assertSee("setAdsViewMode('table')", false)
        ->assertSee("setAdsViewMode('grid')", false)
        ->assertSee("adsViewMode === 'grid'", false)
        ->assertSee("setSponsorshipsViewMode('table')", false)
        ->assertSee("setSponsorshipsViewMode('grid')", false)
        ->assertSee("sponsorshipsViewMode === 'grid'", false);

    $this->actingAs($customer)
        ->get(route('admin.growth.analytics'))
        ->assertForbidden();
});
