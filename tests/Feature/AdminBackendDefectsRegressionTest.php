<?php

use App\Models\AuditLog;
use App\Models\Delivery;
use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function seedAdminFixtures(): array
{
    test()->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $biker = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Fix Kitchen',
        'slug' => 'fix-kitchen',
        'phone' => '09555100100',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Fix Branch',
        'slug' => 'fix-branch',
        'phone' => '09555100101',
        'address' => 'Fix Rd',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $biker->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-FIX-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 8000,
        'delivery_fee' => 2000,
        'total_amount' => 10000,
        'commission_rate' => 15,
        'commission_amount' => 1200,
        'order_status' => 'accepted',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Fix Customer',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    return compact('admin', 'customer', 'owner', 'biker', 'restaurant', 'branch', 'partner', 'order');
}

test('refunds reject unpaid, pending, and failed payments and preserve partial refund integrity', function () {
    $ctx = seedAdminFixtures();

    foreach (['unpaid', 'pending', 'failed'] as $badStatus) {
        $badPayment = Payment::create([
            'order_id' => $ctx['order']->id,
            'payment_method' => 'kbzpay',
            'amount' => 10000,
            'status' => $badStatus,
        ]);

        $this->actingAs($ctx['admin'])
            ->postJson(route('admin.refunds.store', $badPayment), [
                'amount' => 1000,
                'reason' => 'Not paid yet',
            ])
            ->assertStatus(422);
    }

    $paidPayment = Payment::create([
        'order_id' => $ctx['order']->id,
        'payment_method' => 'kbzpay',
        'amount' => 10000,
        'status' => 'paid',
    ]);

    // Pending refund created while paid, then payment flips to failed -> processing must reject
    $staleRefund = Refund::create([
        'payment_id' => $paidPayment->id,
        'amount' => 2000,
        'reason' => 'Chargeback',
        'status' => Refund::STATUS_PENDING,
    ]);
    $paidPayment->forceFill(['status' => 'failed'])->save();

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.refunds.process', $staleRefund), ['status' => Refund::STATUS_PROCESSED])
        ->assertStatus(422);

    // Valid partial refund + full remainder
    $paidPayment->forceFill(['status' => 'paid'])->save();
    $staleRefund->forceFill(['status' => Refund::STATUS_REJECTED])->save();

    $r1 = $this->actingAs($ctx['admin'])
        ->postJson(route('admin.refunds.store', $paidPayment), [
            'amount' => 4000,
            'reason' => 'Missing item',
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.refunds.process', $r1), ['status' => Refund::STATUS_PROCESSED])
        ->assertOk();

    expect($paidPayment->fresh()->status)->toBe('partially_refunded')
        ->and($ctx['order']->fresh()->payment_status)->toBe('partially_refunded');

    // Over-refund rejected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.refunds.store', $paidPayment), [
            'amount' => 7000,
            'reason' => 'Too much',
        ])
        ->assertStatus(422);
});

test('manual delivery assignment enforces dispatchable order status and partner availability', function () {
    $ctx = seedAdminFixtures();

    $ctx['order']->forceFill(['order_status' => 'pending'])->save();

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.orders.assign-delivery', $ctx['order']), [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertStatus(422);

    $ctx['order']->forceFill(['order_status' => 'ready_for_pickup'])->save();
    $ctx['partner']->forceFill(['availability_status' => 'offline'])->save();

    // Unavailable partner rejected by default
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.orders.assign-delivery', $ctx['order']), [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertStatus(422);

    // Explicit audited override succeeds
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.orders.assign-delivery', $ctx['order']), [
            'delivery_partner_id' => $ctx['partner']->id,
            'force_unavailable' => true,
        ])
        ->assertCreated();

    $audit = AuditLog::where('action', 'order.delivery_assigned')->latest('id')->firstOrFail();
    expect($audit->new_values['override_unavailable'])->toBeTrue();
});

test('voucher validation normalizes codes, caps percentage at 100, requires restaurant when restaurant-funded, and checks expiry', function () {
    $ctx = seedAdminFixtures();

    // Percentage > 100 rejected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.vouchers.store'), [
            'code' => 'too-high',
            'name' => 'Too High',
            'discount_type' => 'percentage',
            'discount_value' => 150,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('discount_value');

    // Restaurant-funded without restaurant_profile_id rejected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.vouchers.store'), [
            'code' => 'rest-only',
            'name' => 'Rest Only',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'funded_by' => 'restaurant',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('restaurant_profile_id');

    // Expiry in the past when starts_at omitted rejected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.vouchers.store'), [
            'code' => 'expired-one',
            'name' => 'Expired',
            'discount_type' => 'fixed',
            'discount_value' => 500,
            'expires_at' => now()->subDay()->toIso8601String(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('expires_at');

    // Valid creation with lowercase/spaces normalizes to uppercase
    $voucherId = $this->actingAs($ctx['admin'])
        ->postJson(route('admin.vouchers.store'), [
            'code' => '  save20  ',
            'name' => 'Save 20%',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'funded_by' => 'restaurant',
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'starts_at' => now()->addHour()->toIso8601String(),
            'expires_at' => now()->addDays(5)->toIso8601String(),
        ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'SAVE20')
        ->json('data.id');

    // Lowercase duplicate rejected cleanly via validation (422, not 500)
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.vouchers.store'), [
            'code' => 'save20',
            'name' => 'Duplicate',
            'discount_type' => 'fixed',
            'discount_value' => 500,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');

    // Update with expires_at before stored starts_at rejected
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.vouchers.update', $voucherId), [
            'expires_at' => now()->subHour()->toIso8601String(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('expires_at');
});

test('delivery monitor paginates active deliveries and bounds breadcrumbs per delivery', function () {
    $ctx = seedAdminFixtures();

    for ($i = 1; $i <= 3; $i++) {
        $order = Order::create([
            'order_number' => "ORD-MON-10{$i}",
            'customer_id' => $ctx['customer']->id,
            'restaurant_branch_id' => $ctx['branch']->id,
            'subtotal' => 3000,
            'delivery_fee' => 1000,
            'total_amount' => 4000,
            'commission_rate' => 15,
            'commission_amount' => 450,
            'order_status' => 'on_the_way',
            'recipient_name' => 'Customer',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Yangon',
        ]);

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'tracking_token' => "TRK-MON-10{$i}",
            'delivery_partner_id' => $ctx['partner']->id,
            'status' => 'on_the_way',
            'assigned_at' => now()->subMinutes(10 - $i),
        ]);

        if ($i === 3) {
            for ($p = 1; $p <= 115; $p++) {
                DeliveryLocation::create([
                    'delivery_partner_profile_id' => $ctx['partner']->id,
                    'tracking_code' => $delivery->tracking_token,
                    'latitude' => 16.800 + ($p * 0.0001),
                    'longitude' => 96.150,
                    'recorded_at' => now()->subMinutes(120 - $p),
                ]);
            }
        }
    }

    $res = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.deliveries.active', ['per_page' => 2, 'page' => 1]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.last_page', 2);

    expect(count($res->json('data.0.route')))->toBeLessThanOrEqual(100);
});

test('logo upload cleans up new file and preserves old logo when database persistence fails', function () {
    Storage::fake('public');
    $ctx = seedAdminFixtures();

    $oldPath = UploadedFile::fake()->image('old-logo.png')->store('site/logo', 'public');
    SystemSetting::create([
        'key' => 'site_logo_path',
        'value' => $oldPath,
        'group' => 'identity',
        'type' => 'string',
        'is_public' => true,
        'updated_by' => $ctx['admin']->id,
    ]);

    DB::shouldReceive('transaction')->once()->andThrow(new RuntimeException('Simulated DB failure'));

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settings.logo.upload'), [
            'logo' => UploadedFile::fake()->image('new-logo.png'),
        ])
        ->assertStatus(500);

    Storage::disk('public')->assertExists($oldPath);
    expect(Storage::disk('public')->files('site/logo'))->toBe([$oldPath]);
});
