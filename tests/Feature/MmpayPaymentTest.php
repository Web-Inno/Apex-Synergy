<?php

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\MmpayService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;

function seedMmpayContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    config()->set('services.mmpay', [
        'app_id' => 'MM49404511',
        'publishable_key' => 'pk_test_12345',
        'secret_key' => 'sk_test_secret_98765',
        'api_base_url' => 'https://api.myanmyanpay.com/v1',
        'sdk_url' => 'https://api.myanmyanpay.com/sdk/mmpay-sdk.js',
        'mode' => 'sandbox',
    ]);

    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $otherCustomer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'MMPay Kitchen',
        'slug' => 'mmpay-kitchen',
        'phone' => '09500333111',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'mmpay-main',
        'phone' => '09500333112',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-MM-100',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 12000,
        'delivery_fee' => 1500,
        'total_amount' => 13500,
        'commission_rate' => 10,
        'commission_amount' => 1200,
        'payment_method' => 'mmqr',
        'payment_status' => 'pending',
        'order_status' => 'pending',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);

    $order->items()->create([
        'item_name' => 'Mohinga',
        'unit_price' => 6000,
        'quantity' => 2,
        'addon_total' => 0,
        'line_total' => 12000,
    ]);

    return compact('customer', 'otherCustomer', 'order');
}

test('createPayment performs sandbox handshake, persists gateway_order_id, and reuses pending payment on refresh', function () {
    $ctx = seedMmpayContext();

    Http::fake([
        'https://api.myanmyanpay.com/v1/payments/sandbox-handshake' => Http::response(['btoken' => 'bt_sandbox_abc'], 200),
        'https://api.myanmyanpay.com/v1/payments/create' => Http::response(['success' => true, 'orderId' => 'ORD-1-1'], 200),
    ]);

    $first = $this->actingAs($ctx['customer'])
        ->postJson(route('mmpay.create'), ['order_id' => $ctx['order']->id])
        ->assertOk()
        ->assertJsonPath('data.amount_mmk', 13500)
        ->assertJsonPath('data.status', 'pending');

    $gatewayOrderId = $first->json('data.order_id');
    expect($gatewayOrderId)->toStartWith("ORD-{$ctx['order']->id}-");

    // Second call (e.g., page refresh) returns the same gateway_order_id without calling MMPay again
    $second = $this->actingAs($ctx['customer'])
        ->postJson(route('mmpay.create'), ['order_id' => $ctx['order']->id])
        ->assertOk()
        ->assertJsonPath('data.order_id', $gatewayOrderId);

    Http::assertSentCount(2);
    expect(Payment::where('order_id', $ctx['order']->id)->count())->toBe(1);
});

test('mmpay webhook rejects invalid signature and processes SUCCESS idempotently', function () {
    $ctx = seedMmpayContext();

    $payment = Payment::create([
        'order_id' => $ctx['order']->id,
        'gateway_order_id' => "ORD-{$ctx['order']->id}-1700000000",
        'payment_method' => 'mmqr',
        'amount' => 13500,
        'amount_mmk' => 13500,
        'status' => 'pending',
    ]);

    $body = json_encode([
        'orderId' => $payment->gateway_order_id,
        'status' => 'SUCCESS',
        'transactionRef' => 'MMPAY-TXN-777',
    ], JSON_THROW_ON_ERROR);

    // Invalid signature -> 401
    $this->call('POST', route('mmpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Mmpay-Nonce' => 'nonce-1',
        'HTTP_X-Mmpay-Signature' => 'invalid-sig',
    ], $body)->assertStatus(401);

    // Valid signature -> 200 and marks paid
    $nonce = 'nonce-valid-1';
    $sig = app(MmpayService::class)->signPayload($body, $nonce);

    $this->call('POST', route('mmpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Mmpay-Nonce' => $nonce,
        'HTTP_X-Mmpay-Signature' => $sig,
    ], $body)->assertOk()->assertJsonPath('received', true);

    expect($payment->refresh()->status)->toBe('paid')
        ->and($payment->mmpay_transaction_ref)->toBe('MMPAY-TXN-777')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($ctx['order']->refresh()->payment_status)->toBe('paid')
        ->and(FinancialTransaction::where('order_id', $ctx['order']->id)->count())->toBe(1);

    // Duplicate webhook -> idempotent 200, no duplicate ledger rows
    $this->call('POST', route('mmpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Mmpay-Nonce' => $nonce,
        'HTTP_X-Mmpay-Signature' => $sig,
    ], $body)->assertOk();

    expect(FinancialTransaction::where('order_id', $ctx['order']->id)->count())->toBe(1);

    // Status polling endpoint enforces owner
    $this->actingAs($ctx['customer'])
        ->getJson(route('mmpay.status', $payment->gateway_order_id))
        ->assertOk()
        ->assertJsonPath('data.status', 'paid');

    $this->actingAs($ctx['otherCustomer'])
        ->getJson(route('mmpay.status', $payment->gateway_order_id))
        ->assertForbidden();
});

test('mmpay webhook updates payment status on FAILED and EXPIRED', function () {
    $ctx = seedMmpayContext();

    $payment = Payment::create([
        'order_id' => $ctx['order']->id,
        'gateway_order_id' => "ORD-{$ctx['order']->id}-1700000001",
        'payment_method' => 'mmqr',
        'amount' => 13500,
        'amount_mmk' => 13500,
        'status' => 'pending',
    ]);

    $body = json_encode([
        'orderId' => $payment->gateway_order_id,
        'status' => 'EXPIRED',
    ], JSON_THROW_ON_ERROR);
    $nonce = 'nonce-exp-1';
    $sig = app(MmpayService::class)->signPayload($body, $nonce);

    $this->call('POST', route('mmpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Mmpay-Nonce' => $nonce,
        'HTTP_X-Mmpay-Signature' => $sig,
    ], $body)->assertOk();

    expect($payment->refresh()->status)->toBe('expired')
        ->and($ctx['order']->refresh()->payment_status)->toBe('failed');
});
