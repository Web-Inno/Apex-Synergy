<?php

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function assertContainsRouteUrl(string $html, string $url): void
{
    $normalized = str_replace(['\\\\/', '\\/', '\\u002F', '\\u002f'], '/', html_entity_decode($html, ENT_QUOTES, 'UTF-8'));
    expect(str_contains($normalized, $url))
        ->toBeTrue("Expected response HTML to contain route URL [{$url}].");
}

test('admin dashboard wires finance reporting, tax management, and sidebar links', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard', ['tab' => 'finance']))
        ->assertOk()
        ->assertSee('Finance &amp; Reconciliation', false)
        ->assertSee('Tax Management', false)
        ->assertSee('Finance &amp; Reports', false)
        ->assertSee('Business Growth', false)
        ->assertSee('adminFinancePanel', false)
        ->assertSee('adminTaxPanel', false);

    $html = $response->getContent();
    assertContainsRouteUrl($html, route('admin.finance.summary'));
    assertContainsRouteUrl($html, route('admin.finance.ledger'));
    assertContainsRouteUrl($html, route('admin.finance.reconciliation'));
    assertContainsRouteUrl($html, route('admin.tax-rules.index'));
    assertContainsRouteUrl($html, route('admin.tax.summary'));
    assertContainsRouteUrl($html, route('admin.tax.remittances.store'));

    $this->actingAs($customer)
        ->get(route('admin.dashboard', ['tab' => 'finance']))
        ->assertForbidden();
});

test('admin restaurant detail exposes commission override control wired to existing route', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl-'.uniqid(),
        'phone' => '09520001111',
        'approval_status' => 'approved',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.restaurants.show', $restaurant))
        ->assertOk()
        ->assertSee('Commission Rate Override', false)
        ->assertSee('adminRestaurantCommissionOverride', false);

    assertContainsRouteUrl($response->getContent(), route('admin.restaurants.commission-override', $restaurant));
});

test('admin branches screen exposes location verification, service area, delivery zones, and coverage analytics', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);

    $response = $this->actingAs($admin)
        ->get(route('admin.branches.index'))
        ->assertOk()
        ->assertSee('adminBranchesPage', false)
        ->assertSee('Location &amp; Coverage', false)
        ->assertSee('Coverage Analytics', false);

    $html = $response->getContent();
    assertContainsRouteUrl($html, route('admin.location.analytics'));
    assertContainsRouteUrl($html, route('admin.branches.verify-location', ['branch' => '__ID__']));
    assertContainsRouteUrl($html, route('admin.branches.service-area', ['branch' => '__ID__']));
    assertContainsRouteUrl($html, route('admin.branches.delivery-zones', ['branch' => '__ID__']));
});

test('admin business growth screen exposes full module tabs and action endpoints', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $response = $this->actingAs($admin)
        ->get(route('admin.growth.analytics'))
        ->assertOk()
        ->assertSee('adminGrowthHub', false)
        ->assertSee('Advertisements', false)
        ->assertSee('Business Partners', false)
        ->assertSee('Collaborations', false)
        ->assertSee('Sponsorships', false)
        ->assertSee('Campaigns', false);

    $html = $response->getContent();
    assertContainsRouteUrl($html, route('admin.growth.advertisements.index'));
    assertContainsRouteUrl($html, route('admin.growth.advertisement-invoices.index'));
    assertContainsRouteUrl($html, route('admin.growth.advertising-packages.index'));
    assertContainsRouteUrl($html, route('admin.growth.advertising-placements.index'));
    assertContainsRouteUrl($html, route('admin.growth.business-partners.index'));
    assertContainsRouteUrl($html, route('admin.growth.collaborations.index'));
    assertContainsRouteUrl($html, route('admin.growth.sponsorships.index'));
    assertContainsRouteUrl($html, route('admin.growth.sponsorship-invoices.index'));
    assertContainsRouteUrl($html, route('admin.growth.campaigns.index'));

    $this->actingAs($customer)
        ->get(route('admin.growth.analytics'))
        ->assertForbidden();
});

test('restaurant growth and earnings screens wire growth actions, sidebar links, and settlement history', function () {
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Lotus Kitchen',
        'slug' => 'lotus-kitchen-'.uniqid(),
        'phone' => '09520003333',
        'approval_status' => 'approved',
    ]);

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'main-branch-'.uniqid(),
        'phone' => '09520003333',
        'address' => '123 Pyay Road',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.82,
        'longitude' => 96.13,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $growthResponse = $this->actingAs($owner)
        ->get(route('restaurant.growth.overview'))
        ->assertOk()
        ->assertSee('huhuRestaurantGrowth', false)
        ->assertSee('Business Growth', false)
        ->assertSee('Delivery Coverage', false);

    $growthHtml = $growthResponse->getContent();
    assertContainsRouteUrl($growthHtml, route('restaurant.growth.advertisements.store'));
    assertContainsRouteUrl($growthHtml, route('restaurant.growth.collaboration-proposals.store'));
    assertContainsRouteUrl($growthHtml, route('restaurant.growth.collaboration-agreements.accept', ['agreement' => '__ID__']));
    assertContainsRouteUrl($growthHtml, route('restaurant.growth.sponsorships.store'));
    assertContainsRouteUrl($growthHtml, route('restaurant.growth.campaigns.respond', ['campaign' => '__ID__']));

    $earningsResponse = $this->actingAs($owner)
        ->get(route('restaurant.pages.earnings.index'))
        ->assertOk()
        ->assertSee('huhuRestaurantEarningsHub', false)
        ->assertSee('Settlement &amp; Payout History', false);

    $earningsHtml = $earningsResponse->getContent();
    assertContainsRouteUrl($earningsHtml, route('restaurant.earnings'));
    assertContainsRouteUrl($earningsHtml, route('restaurant.settlements.index'));
    assertContainsRouteUrl($earningsHtml, route('restaurant.pages.subscriptions.index'));
});
