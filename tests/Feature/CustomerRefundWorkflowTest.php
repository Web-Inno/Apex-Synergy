<?php

use App\Models\CustomerRefundDestination;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function seedCustomerRefundContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(PaymentMethodSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer1 = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $customer2 = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Refund Kitchen',
        'slug' => 'refund-kitchen',
        'phone' => '09500444111',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'refund-main',
        'phone' => '09500444112',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $mmqrOrder = Order::create([
        'order_number' => 'ORD-RFD-1',
        'customer_id' => $customer1->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 1500,
        'total_amount' => 11500,
        'commission_rate' => 10,
        'commission_amount' => 1000,
        'payment_method' => 'mmqr',
        'payment_status' => 'paid',
        'order_status' => 'completed',
        'recipient_name' => 'Customer 1',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);
    $item1 = $mmqrOrder->items()->create([
        'item_name' => 'Mohinga',
        'unit_price' => 5000,
        'quantity' => 2,
        'addon_total' => 0,
        'line_total' => 10000,
    ]);
    $mmqrPayment = Payment::create([
        'order_id' => $mmqrOrder->id,
        'gateway_order_id' => 'ORD-1-1700000000',
        'payment_method' => 'mmqr',
        'mmpay_transaction_ref' => 'MMPAY-TXN-1',
        'amount' => 11500,
        'amount_mmk' => 11500,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $kbz = PaymentMethod::where('code', 'kbzpay')->firstOrFail();
    $wave = PaymentMethod::where('code', 'wavepay')->firstOrFail();

    return compact('admin', 'customer1', 'customer2', 'mmqrOrder', 'item1', 'mmqrPayment', 'kbz', 'wave');
}

test('customer can save same phone across multiple providers and cannot view other customers qr', function () {
    Storage::fake('local');
    $ctx = seedCustomerRefundContext();

    $kbzRes = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refund-destinations.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
            'qr_image' => UploadedFile::fake()->image('kbz.png'),
        ])
        ->assertCreated();

    $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refund-destinations.store'), [
            'payment_method_id' => $ctx['wave']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated();

    expect(CustomerRefundDestination::where('user_id', $ctx['customer1']->id)->count())->toBe(2);

    $destId = $kbzRes->json('data.id');
    $this->actingAs($ctx['customer2'])
        ->get(route('customer.refund-destinations.qr', $destId))
        ->assertForbidden();
});

test('customer refund request enforces ownership, mmqr manual destination, limits, and duplicate prevention', function () {
    $ctx = seedCustomerRefundContext();

    $destRes = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refund-destinations.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated();
    $destId = $destRes->json('data.id');

    // Other customer cannot request refund for customer1's order
    $this->actingAs($ctx['customer2'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'amount' => 5000,
            'reason' => 'Not mine',
            'refund_method' => 'manual_transfer',
            'customer_refund_destination_id' => $destId,
        ])
        ->assertForbidden();

    // MMQR cannot use original_payment
    $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'amount' => 5000,
            'reason' => 'Wrong item',
            'refund_method' => 'original_payment',
        ])
        ->assertStatus(422);

    // Invalid amount (> paid amount) rejected
    $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'amount' => 99999,
            'reason' => 'Too much',
            'refund_method' => 'manual_transfer',
            'customer_refund_destination_id' => $destId,
        ])
        ->assertStatus(422);

    // Valid item refund succeeds
    $rfdRes = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'refund_type' => 'item',
            'order_item_id' => $ctx['item1']->id,
            'quantity' => 1,
            'amount' => 5000,
            'reason' => 'Missing item',
            'refund_method' => 'manual_transfer',
            'customer_refund_destination_id' => $destId,
        ])
        ->assertCreated();

    // Duplicate pending refund for same item rejected
    $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'refund_type' => 'item',
            'order_item_id' => $ctx['item1']->id,
            'quantity' => 1,
            'amount' => 5000,
            'reason' => 'Duplicate',
            'refund_method' => 'manual_transfer',
            'customer_refund_destination_id' => $destId,
        ])
        ->assertStatus(422);

    $refundId = $rfdRes->json('data.id');

    // Customer can update destination while pending
    $dest2 = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refund-destinations.store'), [
            'payment_method_id' => $ctx['wave']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($ctx['customer1'])
        ->patchJson(route('customer.refunds.destination', $refundId), [
            'customer_refund_destination_id' => $dest2,
        ])
        ->assertOk();
});

test('approval does not post refund accounting and only confirmed execution posts ledger and notifies customer', function () {
    Storage::fake('local');
    $ctx = seedCustomerRefundContext();

    $destId = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refund-destinations.store'), [
            'payment_method_id' => $ctx['kbz']->id,
            'account_holder_name' => 'Aung Aung',
            'receiving_phone' => '09123456789',
        ])
        ->assertCreated()
        ->json('data.id');

    $refundId = $this->actingAs($ctx['customer1'])
        ->postJson(route('customer.refunds.store'), [
            'order_id' => $ctx['mmqrOrder']->id,
            'amount' => 5000,
            'reason' => 'Missing item',
            'refund_method' => 'manual_transfer',
            'customer_refund_destination_id' => $destId,
        ])
        ->assertCreated()
        ->json('data.id');

    // Approving does NOT post ledger or change payment status
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.refunds.process', $refundId), [
            'status' => 'approved',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect($ctx['mmqrPayment']->refresh()->status)->toBe('paid')
        ->and(FinancialTransaction::where('transaction_type', FinancialTransaction::TYPE_REFUND)->count())->toBe(0);

    // Destination cannot be edited by customer after approval
    $this->actingAs($ctx['customer1'])
        ->patchJson(route('customer.refunds.destination', $refundId), [
            'customer_refund_destination_id' => $destId,
        ])
        ->assertStatus(422);

    // Confirming execution posts ledger, updates payment to partially_refunded, and notifies customer
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.refunds.process', $refundId), [
            'status' => 'processed',
            'execution_method' => 'kbzpay',
            'external_transaction_reference' => 'KBZ-RFD-5544',
            'transfer_receipt' => UploadedFile::fake()->image('refund-slip.png'),
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'processed')
        ->assertJsonPath('data.execution_method', 'kbzpay')
        ->assertJsonPath('data.external_transaction_reference', 'KBZ-RFD-5544');

    expect($ctx['mmqrPayment']->refresh()->status)->toBe('partially_refunded')
        ->and(FinancialTransaction::where('transaction_type', FinancialTransaction::TYPE_REFUND)->count())->toBe(1)
        ->and($ctx['customer1']->notifications()->count())->toBe(2);
});
