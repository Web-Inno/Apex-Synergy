<?php

use App\Models\CodRemittance;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\MmpayCollectionAttempt;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\MmpayService;
use Database\Seeders\RolePermissionSeeder;
use MMPay\MMPay;

function seedMmqrScopeFixture(): array
{
    test()->seed(RolePermissionSeeder::class);

    config()->set('services.mmpay', [
        'app_id' => 'MM49404511',
        'publishable_key' => 'pk_test_12345',
        'secret_key' => 'sk_test_secret_98765',
        'api_base_url' => 'https://ezapi.myanmyanpay.com',
        'callback_url' => 'https://sandbox.example.com/api/mmpay/webhook',
        'mode' => 'sandbox',
    ]);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner1 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $owner2 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $riderUser1 = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $riderUser2 = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant1 = RestaurantProfile::create([
        'user_id' => $owner1->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl-mmqr',
        'phone' => '09111222001',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant1->id,
        'name' => 'Main',
        'slug' => 'golden-bowl-main-mmqr',
        'phone' => '09111222003',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $rider1 = DeliveryPartnerProfile::create([
        'user_id' => $riderUser1->id,
        'vehicle_type' => 'motorbike',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $plan = SubscriptionPlan::create([
        'name' => 'Standard',
        'slug' => 'standard-mmqr',
        'price' => 30000,
        'commission_rate' => 12,
        'billing_cycle' => 'monthly',
        'max_branches' => 3,
        'is_active' => true,
    ]);

    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant1->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 3,
        'commission_rate_snapshot' => 12,
        'status' => 'pending',
    ]);

    $subInvoice = SubscriptionInvoice::create([
        'invoice_number' => 'INV-SUB-MMQR-001',
        'restaurant_subscription_id' => $subscription->id,
        'restaurant_profile_id' => $restaurant1->id,
        'subscription_plan_id' => $plan->id,
        'amount' => 30000,
        'billing_cycle' => 'monthly',
        'status' => SubscriptionInvoice::STATUS_PENDING,
        'issued_at' => now(),
        'due_at' => now()->addDays(7),
    ]);

    $codOrder = Order::create([
        'order_number' => 'ORD-COD-MMQR-1',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 12,
        'commission_amount' => 1200,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'paid',
        'order_status' => 'completed',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    $codPayment = Payment::create([
        'order_id' => $codOrder->id,
        'payment_method' => 'cash_on_delivery',
        'amount' => 12000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $codRemittance = CodRemittance::create([
        'delivery_partner_id' => $rider1->id,
        'rider_id' => $riderUser1->id,
        'order_id' => $codOrder->id,
        'payment_id' => $codPayment->id,
        'amount_collected' => 12000,
        'amount_remitted' => 0,
        'status' => CodRemittance::STATUS_PENDING,
        'collected_at' => now(),
    ]);

    return compact('admin', 'owner1', 'owner2', 'riderUser1', 'riderUser2', 'subInvoice', 'codRemittance');
}

test('subscription invoice and COD remittance MMQR collections work while Growth types are excluded', function () {
    $ctx = seedMmqrScopeFixture();

    $sdkMock = \Mockery::mock(MMPay::class);
    $sdkMock->shouldReceive('pay')
        ->twice()
        ->andReturn(
            ['status' => 'PENDING', 'vendorQrRefId' => 'QR-SUB-1', 'amount' => 30000, 'currency' => 'MMK', 'qr' => 'QR_SUB'],
            ['status' => 'PENDING', 'vendorQrRefId' => 'QR-COD-1', 'amount' => 12000, 'currency' => 'MMK', 'qr' => 'QR_COD']
        );
    $serviceMock = \Mockery::mock(MmpayService::class)->makePartial();
    $serviceMock->shouldReceive('makeSdk')->andReturn($sdkMock);
    app()->instance(MmpayService::class, $serviceMock);

    // Growth types rejected from MMQR collections
    foreach (['advertisement_invoice', 'sponsorship_invoice', 'collaboration'] as $disallowed) {
        $this->actingAs($ctx['admin'])
            ->postJson(route('admin.mmpay.collections.initiate'), [
                'payable_type' => $disallowed,
                'payable_id' => 1,
            ])
            ->assertStatus(422);
    }

    // Restaurant subscription invoice MMQR
    $this->actingAs($ctx['owner2'])->postJson(route('restaurant.subscription-invoices.mmqr', $ctx['subInvoice']))->assertForbidden();
    $subGwId = $this->actingAs($ctx['owner1'])->postJson(route('restaurant.subscription-invoices.mmqr', $ctx['subInvoice']))->assertOk()->json('data.order_id');

    // Rider COD remittance MMQR
    $this->actingAs($ctx['riderUser2'])->postJson(route('delivery.cod-remittances.mmqr', $ctx['codRemittance']))->assertForbidden();
    $codGwId = $this->actingAs($ctx['riderUser1'])->postJson(route('delivery.cod-remittances.mmqr', $ctx['codRemittance']))->assertOk()->json('data.order_id');

    foreach ([[$subGwId, 30000, 'QR-SUB-1'], [$codGwId, 12000, 'QR-COD-1']] as [$gwId, $amt, $ref]) {
        $body = json_encode(['orderId' => $gwId, 'status' => 'SUCCESS', 'amount' => $amt, 'currency' => 'MMK', 'vendorQrRefId' => $ref], JSON_THROW_ON_ERROR);
        $nonce = 'nonce-'.$gwId;
        $sig = app(MmpayService::class)->signPayload($body, $nonce);
        $this->call('POST', route('mmpay.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-Mmpay-Nonce' => $nonce,
            'HTTP_X-Mmpay-Signature' => $sig,
        ], $body)->assertOk();
    }

    expect($ctx['subInvoice']->refresh()->status)->toBe(SubscriptionInvoice::STATUS_PAID)
        ->and($ctx['codRemittance']->refresh()->status)->toBe(CodRemittance::STATUS_VERIFIED)
        ->and(FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$ctx['subInvoice']->id.':paid')->count())->toBe(1)
        ->and(FinancialTransaction::where('idempotency_key', 'cod:remit:'.$ctx['codRemittance']->id)->count())->toBe(1);
});
