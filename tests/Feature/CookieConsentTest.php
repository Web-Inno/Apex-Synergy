<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\PublicPage;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SiteSettingsAndPagesSeeder::class]);
});

it('serves the cms cookie policy page and does not overwrite admin-edited content on reseed', function () {
    $page = PublicPage::where('slug', 'cookie-policy')->firstOrFail();
    $page->forceFill([
        'title' => 'Reviewed Cookie Policy',
        'content' => 'Custom admin-reviewed cookie policy text.',
        'is_published' => true,
        'version' => '2.1.0',
    ])->save();

    $this->seed(SiteSettingsAndPagesSeeder::class);

    $page->refresh();
    expect($page->title)->toBe('Reviewed Cookie Policy')
        ->and($page->content)->toBe('Custom admin-reviewed cookie policy text.');

    $this->get(route('cookie-policy'))
        ->assertOk()
        ->assertSee('Reviewed Cookie Policy')
        ->assertSee('Custom admin-reviewed cookie policy text.')
        ->assertSee('Manage Cookie Settings');
});

it('renders cookie consent banner, customize dialog, and footer reopen control across public and authenticated layouts', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222888',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $rider = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Cookie Kitchen',
        'slug' => 'cookie-kitchen',
        'phone' => '09111222555',
        'approval_status' => 'approved',
    ]);

    DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorbike',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    foreach ([
        fn () => $this->get(route('cookie-policy')),
        fn () => $this->actingAs($customer)->get(route('customer.orders.index')),
        fn () => $this->actingAs($owner)->get(route('restaurant.dashboard')),
        fn () => $this->actingAs($rider)->get(route('delivery.dashboard')),
        fn () => $this->actingAs($admin)->get(route('admin.dashboard')),
    ] as $request) {
        $request()
            ->assertOk()
            ->assertSee('cookie-consent-config', false)
            ->assertSee('Accept all', false)
            ->assertSee('Reject optional', false)
            ->assertSee('Customize', false)
            ->assertSee('Cookie Settings', false);
    }
});

it('preserves authenticated session when optional cookies are rejected', function () {
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222889',
        'phone_verified_at' => now(),
    ]);

    $rejectedPayload = json_encode([
        'v' => config('cookie_consent.policy_version', '1.0.0'),
        'necessary' => true,
        'analytics' => false,
        'marketing' => false,
        'ts' => time(),
    ]);

    $this->actingAs($customer)
        ->withCookie(config('cookie_consent.cookie_name', 'huhu_cookie_consent'), $rejectedPayload)
        ->get(route('customer.orders.index'))
        ->assertOk();
});
