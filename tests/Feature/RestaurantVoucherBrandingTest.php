<?php

use App\Models\AuditLog;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Campaigns\VoucherCheckoutService;
use Database\Seeders\RolePermissionSeeder;

function setupRestaurantVoucherContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $owner = User::factory()->create(['role_id' => $restaurantRole->id]);
    $otherOwner = User::factory()->create(['role_id' => $restaurantRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);

    $profile = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Spoon Kitchen',
        'slug' => 'golden-spoon-kitchen',
        'logo' => 'logos/golden-spoon.png',
        'phone' => '09500123456',
        'approval_status' => 'approved',
    ]);

    $otherProfile = RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Other Kitchen',
        'slug' => 'other-kitchen',
        'phone' => '09500123457',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $profile->id,
        'name' => 'Main Branch',
        'slug' => 'golden-spoon-main',
        'phone' => '09500123458',
        'address' => '100 Food Street',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $otherBranch = RestaurantBranch::create([
        'restaurant_profile_id' => $otherProfile->id,
        'name' => 'Other Main Branch',
        'slug' => 'other-kitchen-main',
        'phone' => '09500123459',
        'address' => '200 Food Street',
        'latitude' => 16.8100000,
        'longitude' => 96.1600000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    return compact('owner', 'otherOwner', 'customer', 'profile', 'otherProfile', 'branch', 'otherBranch');
}

test('restaurant can generate restaurant-funded vouchers and print branded coupons', function () {
    $ctx = setupRestaurantVoucherContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.vouchers.index'))
        ->assertOk()
        ->assertSee('Branded Vouchers')
        ->assertSee('Golden Spoon Kitchen')
        ->assertSee('/storage/logos/golden-spoon.png');

    $this->actingAs($ctx['owner'])
        ->getJson(route('restaurant.vouchers.index'))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.vouchers.store'), [
            'name' => 'Weekend Special',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'minimum_order_amount' => 10000,
            'maximum_discount' => 5000,
            'usage_limit' => 100,
            'per_user_limit' => 2,
            'expires_at' => now()->addMonth()->toDateTimeString(),
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Weekend Special')
        ->assertJsonPath('data.funded_by', 'restaurant');

    $voucher = Voucher::query()->firstOrFail();

    expect($voucher->restaurant_profile_id)->toBe($ctx['profile']->id)
        ->and($voucher->funded_by)->toBe('restaurant')
        ->and((float) $voucher->restaurant_share_pct)->toBe(100.0)
        ->and((float) $voucher->platform_share_pct)->toBe(0.0)
        ->and((float) $voucher->sponsor_share_pct)->toBe(0.0)
        ->and($voucher->code)->toMatch('/^GOLDEN-[A-Z0-9]{6}$/');

    expect(AuditLog::where('action', 'voucher.created')->where('auditable_id', $voucher->id)->exists())->toBeTrue();

    $this->actingAs($ctx['owner'])
        ->getJson(route('restaurant.vouchers.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $voucher->id)
        ->assertJsonPath('data.0.can_manage', true)
        ->assertJsonPath('data.0.used_count', 0);

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.vouchers.print', ['voucher' => $voucher, 'copies' => 2]))
        ->assertOk()
        ->assertSee('Golden Spoon Kitchen')
        ->assertSee('/storage/logos/golden-spoon.png')
        ->assertSee($voucher->code)
        ->assertSee('20% OFF')
        ->assertSee('Print 2 vouchers');
});

test('restaurant voucher creation validates codes, discounts, and dates', function () {
    $ctx = setupRestaurantVoucherContext();

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.vouchers.store'), [
            'name' => 'Bad Dates',
            'discount_type' => 'fixed',
            'discount_value' => 500,
            'starts_at' => now()->addDays(5)->toDateTimeString(),
            'expires_at' => now()->addDays(2)->toDateTimeString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('expires_at');

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.vouchers.store'), [
            'name' => 'Too Much',
            'discount_type' => 'percentage',
            'discount_value' => 120,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('discount_value');

    $existing = Voucher::create([
        'restaurant_profile_id' => $ctx['profile']->id,
        'code' => 'TAKEN10',
        'name' => 'Existing',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'funded_by' => 'restaurant',
        'restaurant_share_pct' => 100,
        'platform_share_pct' => 0,
        'sponsor_share_pct' => 0,
        'starts_at' => now(),
        'is_active' => true,
    ]);

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.vouchers.store'), [
            'code' => 'taken10',
            'name' => 'Duplicate',
            'discount_type' => 'fixed',
            'discount_value' => 100,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.vouchers.store'), [
            'code' => 'fresh05',
            'name' => 'Fresh Code',
            'discount_type' => 'fixed',
            'discount_value' => 100,
        ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'FRESH05');

    expect($existing->code)->toBe('TAKEN10');
});

test('restaurant voucher update, deactivation, and checkout redemption are tenant-scoped and restaurant-funded', function () {
    $ctx = setupRestaurantVoucherContext();

    $voucher = Voucher::create([
        'restaurant_profile_id' => $ctx['profile']->id,
        'code' => 'GOLDEN20',
        'name' => 'Golden Twenty',
        'discount_type' => 'percentage',
        'discount_value' => 20,
        'minimum_order_amount' => 0,
        'maximum_discount' => 5000,
        'usage_limit' => 10,
        'per_user_limit' => 1,
        'funded_by' => 'restaurant',
        'restaurant_share_pct' => 100,
        'platform_share_pct' => 0,
        'sponsor_share_pct' => 0,
        'starts_at' => now()->subHour(),
        'expires_at' => now()->addMonth(),
        'is_active' => true,
    ]);

    $this->actingAs($ctx['otherOwner'])
        ->getJson(route('restaurant.vouchers.index'))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->actingAs($ctx['otherOwner'])
        ->patchJson(route('restaurant.vouchers.update', $voucher), ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($ctx['otherOwner'])
        ->deleteJson(route('restaurant.vouchers.destroy', $voucher))
        ->assertForbidden();

    $this->actingAs($ctx['otherOwner'])
        ->get(route('restaurant.pages.vouchers.print', $voucher))
        ->assertForbidden();

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.vouchers.update', $voucher), [
            'name' => 'Golden Twenty Updated',
            'usage_limit' => 25,
            'per_user_limit' => 2,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Golden Twenty Updated');

    $voucher->refresh();
    expect($voucher->name)->toBe('Golden Twenty Updated')
        ->and($voucher->usage_limit)->toBe(25)
        ->and($voucher->funded_by)->toBe('restaurant');

    $pricing = app(VoucherCheckoutService::class)->validateAndCalculate(
        $voucher->code,
        $ctx['customer'],
        $ctx['branch'],
        10000,
        500
    );

    expect($pricing['discount_amount'])->toBe(2000.0)
        ->and($pricing['restaurant_funded_amount'])->toBe(2000.0)
        ->and($pricing['platform_funded_amount'])->toBe(0.0)
        ->and($pricing['sponsor_funded_amount'])->toBe(0.0);

    expect(fn () => app(VoucherCheckoutService::class)->validateAndCalculate(
        $voucher->code,
        $ctx['customer'],
        $ctx['otherBranch'],
        10000,
        500
    ))->toThrow('InvalidArgumentException', 'Voucher is not valid for this restaurant.');

    $this->actingAs($ctx['owner'])
        ->deleteJson(route('restaurant.vouchers.destroy', $voucher))
        ->assertOk();

    expect($voucher->fresh()->is_active)->toBeFalse();
});

test('restaurant can print but cannot manage platform-funded vouchers tied to its profile', function () {
    $ctx = setupRestaurantVoucherContext();

    $voucher = Voucher::create([
        'restaurant_profile_id' => $ctx['profile']->id,
        'code' => 'HUHUPLAT10',
        'name' => 'Platform Promo',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'funded_by' => 'platform',
        'restaurant_share_pct' => 0,
        'platform_share_pct' => 100,
        'sponsor_share_pct' => 0,
        'starts_at' => now()->subHour(),
        'is_active' => true,
    ]);

    $this->actingAs($ctx['owner'])
        ->getJson(route('restaurant.vouchers.index'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $voucher->id)
        ->assertJsonPath('data.0.can_manage', false);

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.vouchers.update', $voucher), ['name' => 'Changed'])
        ->assertForbidden();

    $this->actingAs($ctx['owner'])
        ->deleteJson(route('restaurant.vouchers.destroy', $voucher))
        ->assertForbidden();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.vouchers.print', $voucher))
        ->assertOk()
        ->assertSee('Golden Spoon Kitchen')
        ->assertSee('HUHUPLAT10')
        ->assertSee('10% OFF');
});
