<?php

use App\Models\Advertisement;
use App\Models\AdvertisingPlacement;
use App\Models\AuditLog;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function seedBulkContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerRoleId = Role::where('slug', 'delivery_partner')->value('id');

    $rPending = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Pending Kitchen',
        'slug' => 'pending-kitchen',
        'phone' => '09500111001',
        'approval_status' => 'pending',
    ]);
    $rApproved = RestaurantProfile::create([
        'user_id' => User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')])->id,
        'name' => 'Approved Kitchen',
        'slug' => 'approved-kitchen',
        'phone' => '09500111002',
        'approval_status' => 'approved',
    ]);

    $bPending = RestaurantBranch::create([
        'restaurant_profile_id' => $rApproved->id,
        'name' => 'Pending Branch',
        'slug' => 'pending-branch',
        'phone' => '09500222001',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'pending',
        'operating_status' => 'online',
    ]);
    $bApproved = RestaurantBranch::create([
        'restaurant_profile_id' => $rApproved->id,
        'name' => 'Online Branch',
        'slug' => 'online-branch',
        'phone' => '09500222002',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $riderPending = DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'pending',
        'availability_status' => 'offline',
    ]);
    $riderApproved = DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'bicycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $paidPlan = SubscriptionPlan::create([
        'name' => 'Pro Plan',
        'slug' => 'pro-bulk',
        'price' => 30000,
        'billing_cycle' => 'monthly',
        'duration_days' => 30,
        'max_branches' => 3,
        'max_menu_items' => 100,
        'commission_rate' => 12,
        'is_active' => true,
    ]);

    $subActive = RestaurantSubscription::create([
        'restaurant_profile_id' => $rApproved->id,
        'subscription_plan_id' => $paidPlan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDays(29),
        'max_branches_snapshot' => 3,
        'max_menu_items_snapshot' => 100,
        'commission_rate_snapshot' => 12,
        'is_complimentary' => true,
    ]);

    $subUnpaidSuspended = RestaurantSubscription::create([
        'restaurant_profile_id' => $rPending->id,
        'subscription_plan_id' => $paidPlan->id,
        'status' => 'suspended',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDays(29),
        'max_branches_snapshot' => 3,
        'max_menu_items_snapshot' => 100,
        'commission_rate_snapshot' => 12,
        'is_complimentary' => false,
    ]);
    SubscriptionInvoice::create([
        'restaurant_subscription_id' => $subUnpaidSuspended->id,
        'restaurant_profile_id' => $rPending->id,
        'subscription_plan_id' => $paidPlan->id,
        'invoice_number' => 'INV-BULK-1',
        'amount' => 30000,
        'currency' => 'MMK',
        'status' => SubscriptionInvoice::STATUS_PENDING,
        'issued_at' => now(),
    ]);

    $orderPending = Order::create([
        'order_number' => 'ORD-BULK-1',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $bApproved->id,
        'subtotal' => 5000,
        'delivery_fee' => 1000,
        'total_amount' => 6000,
        'commission_rate' => 12,
        'commission_amount' => 600,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'unpaid',
        'order_status' => 'pending',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);
    $orderPaid = Order::create([
        'order_number' => 'ORD-BULK-2',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $bApproved->id,
        'subtotal' => 5000,
        'delivery_fee' => 1000,
        'total_amount' => 6000,
        'commission_rate' => 12,
        'commission_amount' => 600,
        'payment_method' => 'kbzpay',
        'payment_status' => 'paid',
        'order_status' => 'pending',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);
    $orderCompleted = Order::create([
        'order_number' => 'ORD-BULK-3',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $bApproved->id,
        'subtotal' => 5000,
        'delivery_fee' => 1000,
        'total_amount' => 6000,
        'commission_rate' => 12,
        'commission_amount' => 600,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'paid',
        'order_status' => 'completed',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);

    $placement = AdvertisingPlacement::create([
        'code' => 'home_banner_bulk',
        'name' => 'Home Banner',
        'max_concurrent_ads' => 5,
        'is_active' => true,
    ]);
    $adSubmitted = Advertisement::create([
        'name' => 'Submitted House Ad',
        'advertiser_type' => 'platform',
        'advertising_placement_id' => $placement->id,
        'ad_type' => 'homepage_banner',
        'is_house_ad' => true,
        'title' => 'Promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(5),
        'price_snapshot' => 0,
        'currency' => 'MMK',
        'payment_status' => Advertisement::PAYMENT_WAIVED,
        'approval_status' => Advertisement::APPROVAL_SUBMITTED,
        'publication_status' => Advertisement::PUB_DRAFT,
        'created_by' => $admin->id,
    ]);
    $adActive = Advertisement::create([
        'name' => 'Active House Ad',
        'advertiser_type' => 'platform',
        'advertising_placement_id' => $placement->id,
        'ad_type' => 'homepage_banner',
        'is_house_ad' => true,
        'title' => 'Active Promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(5),
        'price_snapshot' => 0,
        'currency' => 'MMK',
        'payment_status' => Advertisement::PAYMENT_WAIVED,
        'approval_status' => Advertisement::APPROVAL_APPROVED,
        'publication_status' => Advertisement::PUB_ACTIVE,
        'created_by' => $admin->id,
    ]);

    return compact(
        'admin',
        'customer',
        'rPending',
        'rApproved',
        'bPending',
        'bApproved',
        'riderPending',
        'riderApproved',
        'subActive',
        'subUnpaidSuspended',
        'orderPending',
        'orderPaid',
        'orderCompleted',
        'adSubmitted',
        'adActive'
    );
}

test('bulk endpoints enforce permissions and block non-admin users', function () {
    $ctx = seedBulkContext();

    $this->actingAs($ctx['customer'])
        ->postJson(route('admin.restaurants.bulk'), [
            'action' => 'approve',
            'ids' => [$ctx['rPending']->id],
        ])
        ->assertForbidden();

    // Admin without restaurants.approve cannot bulk approve restaurants
    $limitedAdminRole = Role::create(['name' => 'Limited', 'slug' => 'limited_admin', 'is_system' => false, 'status' => 'active']);
    $limitedAdmin = User::factory()->create(['role_id' => $limitedAdminRole->id]);

    $this->actingAs($limitedAdmin)
        ->postJson(route('admin.restaurants.bulk'), [
            'action' => 'approve',
            'ids' => [$ctx['rPending']->id],
        ])
        ->assertForbidden();
});

test('bulk consequential actions require a reason and handle mixed eligibility, stale ids, and audit logs', function () {
    $ctx = seedBulkContext();

    // Reject without reason fails validation
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.restaurants.bulk'), [
            'action' => 'reject',
            'ids' => [$ctx['rPending']->id],
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    // Mixed eligibility + non-existent ID for restaurants approve
    $res = $this->actingAs($ctx['admin'])
        ->postJson(route('admin.restaurants.bulk'), [
            'action' => 'approve',
            'ids' => [$ctx['rPending']->id, $ctx['rApproved']->id, 999999],
        ])
        ->assertOk()
        ->assertJsonPath('summary.requested', 3)
        ->assertJsonPath('summary.succeeded', 1)
        ->assertJsonPath('summary.skipped', 1)
        ->assertJsonPath('summary.failed', 1);

    expect($ctx['rPending']->refresh()->approval_status)->toBe('approved')
        ->and(AuditLog::where('action', 'restaurant.bulk.approve')->where('auditable_id', $ctx['rPending']->id)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'restaurant.bulk.approve')->where('auditable_id', $ctx['rApproved']->id)->exists())->toBeFalse();
});

test('bulk branch coverage suspend/restore and delivery partner verify/suspend enforce state transitions', function () {
    $ctx = seedBulkContext();

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.branches.bulk'), [
            'action' => 'suspend',
            'ids' => [$ctx['bApproved']->id, $ctx['bPending']->id],
            'reason' => 'Temporary zone maintenance',
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1)
        ->assertJsonPath('summary.skipped', 1);

    expect($ctx['bApproved']->refresh()->approval_status)->toBe('suspended')
        ->and($ctx['bApproved']->operating_status)->toBe('offline');

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.branches.bulk'), [
            'action' => 'restore',
            'ids' => [$ctx['bApproved']->id],
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1);

    expect($ctx['bApproved']->refresh()->approval_status)->toBe('approved')
        ->and($ctx['bApproved']->operating_status)->toBe('online');

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.delivery-partners.bulk'), [
            'action' => 'verify',
            'ids' => [$ctx['riderPending']->id, $ctx['riderApproved']->id],
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1)
        ->assertJsonPath('summary.skipped', 1);

    expect($ctx['riderPending']->refresh()->verification_status)->toBe('approved');
});

test('bulk subscription resume enforces payment verification and order cancel protects paid and completed orders', function () {
    $ctx = seedBulkContext();

    // Unpaid suspended subscription cannot be bulk-resumed
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.subscriptions.bulk'), [
            'action' => 'resume',
            'ids' => [$ctx['subUnpaidSuspended']->id, $ctx['subActive']->id],
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 0)
        ->assertJsonPath('summary.skipped', 1)
        ->assertJsonPath('summary.failed', 1);

    expect($ctx['subUnpaidSuspended']->refresh()->status)->toBe('suspended');

    // Orders: only unpaid pending order is cancelled; paid & completed orders are protected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.orders.bulk'), [
            'action' => 'cancel',
            'ids' => [$ctx['orderPending']->id, $ctx['orderPaid']->id, $ctx['orderCompleted']->id],
            'reason' => 'Bulk operational cancellation',
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1)
        ->assertJsonPath('summary.skipped', 1)
        ->assertJsonPath('summary.failed', 1);

    expect($ctx['orderPending']->refresh()->order_status)->toBe('cancelled')
        ->and($ctx['orderPaid']->refresh()->order_status)->toBe('pending')
        ->and($ctx['orderCompleted']->refresh()->order_status)->toBe('completed');
});

test('bulk advertisements approve and pause respect permissions, states, and audit logs', function () {
    $ctx = seedBulkContext();

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.growth.advertisements.bulk'), [
            'action' => 'approve',
            'ids' => [$ctx['adSubmitted']->id, $ctx['adActive']->id],
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1)
        ->assertJsonPath('summary.skipped', 1);

    expect($ctx['adSubmitted']->refresh()->approval_status)->toBe(Advertisement::APPROVAL_APPROVED);

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.growth.advertisements.bulk'), [
            'action' => 'pause',
            'ids' => [$ctx['adActive']->id],
            'reason' => 'Pause for schedule adjustment',
        ])
        ->assertOk()
        ->assertJsonPath('summary.succeeded', 1);

    expect($ctx['adActive']->refresh()->publication_status)->toBe(Advertisement::PUB_PAUSED)
        ->and(AuditLog::where('action', 'advertisement.bulk.pause')->where('auditable_id', $ctx['adActive']->id)->exists())->toBeTrue();
});
