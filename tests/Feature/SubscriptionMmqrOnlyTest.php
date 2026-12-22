<?php

use App\Models\MmpayCollectionAttempt;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\MmpayService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Http;
use MMPay\MMPay;

function seedSubscriptionMmqrContext(): array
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
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl-sub-mmqr',
        'phone' => '09111222001',
        'approval_status' => 'approved',
    ]);

    $otherRestaurant = RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Silver Spoon',
        'slug' => 'silver-spoon-sub-mmqr',
        'phone' => '09111222002',
        'approval_status' => 'approved',
    ]);

    $plan = SubscriptionPlan::create([
        'name' => 'Pro Monthly',
        'slug' => 'pro-monthly-mmqr-only',
        'price' => 50000,
        'commission_rate' => 10,
        'billing_cycle' => 'monthly',
        'max_branches' => 5,
        'is_active' => true,
    ]);

    return compact('admin', 'owner', 'otherOwner', 'customer', 'restaurant', 'otherRestaurant', 'plan');
}

function mockMmpaySdk(MMPay $sdkMock): void
{
    $serviceMock = \Mockery::mock(MmpayService::class)->makePartial();
    $serviceMock->shouldReceive('makeSdk')->andReturn($sdkMock);
    app()->instance(MmpayService::class, $serviceMock);
}

function postSignedSubscriptionWebhook(array $payload)
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $nonce = 'nonce-' . ($payload['orderId'] ?? uniqid());
    $sig = app(MmpayService::class)->signPayload($body, $nonce);

    return test()->call('POST', route('mmpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Mmpay-Nonce' => $nonce,
        'HTTP_X-Mmpay-Signature' => $sig,
    ], $body);
}

test('restaurant subscription request creates mmqr invoice and initiates mmqr qr without manual options', function () {
    $ctx = seedSubscriptionMmqrContext();

    $sdkMock = \Mockery::mock(MMPay::class);
    $sdkMock->shouldReceive('pay')
        ->once()
        ->andReturn([
            'orderId' => 'SUB-1-TEST',
            'amount' => 50000,
            'currency' => 'MMK',
            'qr' => '000201010212SUBQR',
            'vendorQrRefId' => 'VQR-SUB-001',
            'status' => 'PENDING',
        ]);
    mockMmpaySdk($sdkMock);

    $subRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
            'payment_method' => 'mmqr',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('invoice.status', SubscriptionInvoice::STATUS_PENDING)
        ->assertJsonPath('invoice.payment_method', 'mmqr');

    $invoiceId = $subRes->json('invoice.id');

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertOk()
        ->assertJsonPath('data.qr', '000201010212SUBQR')
        ->assertJsonPath('data.amount_mmk', 50000)
        ->assertJsonPath('data.status', MmpayCollectionAttempt::STATUS_PENDING);
});

test('subscription request rejects manual payment methods and admin cannot manually mark mmqr invoice paid', function (string $manualMethod) {
    $ctx = seedSubscriptionMmqrContext();

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
            'payment_method' => $manualMethod,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('payment_method');

    $subRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertCreated()
        ->assertJsonPath('invoice.payment_method', 'mmqr');

    $invoiceId = $subRes->json('invoice.id');

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.subscription-invoices.pay', $invoiceId), [
            'payment_method' => $manualMethod,
            'payment_reference' => 'MANUAL-REF-1',
        ])
        ->assertStatus(422);

    $invoice = SubscriptionInvoice::findOrFail($invoiceId);
    expect($invoice->status)->toBe(SubscriptionInvoice::STATUS_PENDING);
})->with(['kbzpay', 'wavepay', 'ayapay', 'bank_transfer', 'cash', 'manual']);

test('only verified mmqr success webhook marks subscription invoice paid and activates subscription', function () {
    $ctx = seedSubscriptionMmqrContext();

    $sdkMock = \Mockery::mock(MMPay::class);
    $sdkMock->shouldReceive('pay')
        ->twice()
        ->andReturn(
            [
                'orderId' => 'SUB-WEBHOOK-01',
                'amount' => 50000,
                'currency' => 'MMK',
                'qr' => '000201010212WEBHOOK',
                'vendorQrRefId' => 'VQR-SUB-002',
                'status' => 'PENDING',
            ],
            [
                'orderId' => 'SUB-RETRY-02',
                'amount' => 50000,
                'currency' => 'MMK',
                'qr' => '000201010212RETRY',
                'vendorQrRefId' => 'VQR-SUB-003',
                'status' => 'PENDING',
            ]
        );
    mockMmpaySdk($sdkMock);

    $subRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertCreated();

    $subscriptionId = $subRes->json('data.id');
    $invoiceId = $subRes->json('invoice.id');

    $initRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertOk();

    $gatewayOrderId = $initRes->json('data.order_id');

    // Failed webhook keeps invoice unpaid and retryable
    postSignedSubscriptionWebhook([
        'orderId' => $gatewayOrderId,
        'amount' => 50000,
        'currency' => 'MMK',
        'status' => 'FAILED',
        'vendorQrRefId' => 'VQR-FAIL',
        'method' => 'MMQR',
    ])->assertOk();

    expect(SubscriptionInvoice::findOrFail($invoiceId)->status)->toBe(SubscriptionInvoice::STATUS_PENDING)
        ->and(RestaurantSubscription::findOrFail($subscriptionId)->status)->toBe('pending');

    // Mismatched amount webhook must not mark invoice paid (enters reconciliation_required)
    $retryRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertOk();

    $retryOrderId = $retryRes->json('data.order_id');
    expect(RestaurantSubscription::where('restaurant_profile_id', $ctx['restaurant']->id)->count())->toBe(1)
        ->and(SubscriptionInvoice::where('restaurant_profile_id', $ctx['restaurant']->id)->count())->toBe(1);

    postSignedSubscriptionWebhook([
        'orderId' => $retryOrderId,
        'amount' => 1000,
        'currency' => 'MMK',
        'status' => 'SUCCESS',
        'vendorQrRefId' => 'VQR-BAD',
        'method' => 'MMQR',
    ])->assertOk();

    expect(SubscriptionInvoice::findOrFail($invoiceId)->status)->toBe(SubscriptionInvoice::STATUS_PENDING)
        ->and(RestaurantSubscription::findOrFail($subscriptionId)->status)->toBe('pending')
        ->and(MmpayCollectionAttempt::where('gateway_order_id', $retryOrderId)->value('status'))
        ->toBe(MmpayCollectionAttempt::STATUS_RECONCILIATION_REQUIRED);

    // Verified SUCCESS webhook on a valid attempt marks paid and activates subscription
    $attempt3 = MmpayCollectionAttempt::create([
        'payable_type' => MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE,
        'payable_id' => $invoiceId,
        'gateway_order_id' => 'SUB-VALID-03',
        'amount_mmk' => 50000,
        'currency' => 'MMK',
        'status' => MmpayCollectionAttempt::STATUS_PENDING,
        'initiated_by' => $ctx['owner']->id,
        'provider_status' => 'PENDING',
        'expires_at' => now()->addMinutes(15),
    ]);

    postSignedSubscriptionWebhook([
        'orderId' => $attempt3->gateway_order_id,
        'amount' => 50000,
        'currency' => 'MMK',
        'status' => 'SUCCESS',
        'vendorQrRefId' => 'VQR-SUB-OK',
        'method' => 'MMQR',
    ])->assertOk();

    $invoice = SubscriptionInvoice::findOrFail($invoiceId);
    $subscription = RestaurantSubscription::findOrFail($subscriptionId);

    expect($invoice->status)->toBe(SubscriptionInvoice::STATUS_PAID)
        ->and($invoice->payment_method)->toBe('mmqr')
        ->and($invoice->payment_reference)->toBe('VQR-SUB-OK')
        ->and($subscription->status)->toBe('active');
});

test('provider failure during qr initiation leaves invoice unpaid and retryable without duplicate records', function () {
    $ctx = seedSubscriptionMmqrContext();

    $subRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertCreated();

    $invoiceId = $subRes->json('invoice.id');

    $attempt = 0;
    $sdkMock = \Mockery::mock(MMPay::class);
    $sdkMock->shouldReceive('pay')
        ->twice()
        ->andReturnUsing(function () use (&$attempt): array {
            $attempt++;
            if ($attempt === 1) {
                throw new \RuntimeException('Gateway unreachable');
            }

            return [
                'orderId' => 'SUB-RECOVER-01',
                'amount' => 50000,
                'currency' => 'MMK',
                'qr' => '000201010212RECOVER',
                'vendorQrRefId' => 'VQR-RECOVER',
                'status' => 'PENDING',
            ];
        });
    mockMmpaySdk($sdkMock);

    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertStatus(502);

    expect(SubscriptionInvoice::findOrFail($invoiceId)->status)->toBe(SubscriptionInvoice::STATUS_PENDING)
        ->and(RestaurantSubscription::where('restaurant_profile_id', $ctx['restaurant']->id)->count())->toBe(1)
        ->and(SubscriptionInvoice::where('restaurant_profile_id', $ctx['restaurant']->id)->count())->toBe(1);

    // Subsequent retry succeeds cleanly
    $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertOk()
        ->assertJsonPath('data.qr', '000201010212RECOVER');
});

test('other restaurant owner and customer cannot initiate mmqr for another restaurants subscription invoice', function () {
    $ctx = seedSubscriptionMmqrContext();

    $subRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['plan']->id,
        ])
        ->assertCreated();

    $invoiceId = $subRes->json('invoice.id');

    $this->actingAs($ctx['otherOwner'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertForbidden();

    $this->actingAs($ctx['customer'])
        ->postJson(route('restaurant.subscription-invoices.mmqr', $invoiceId))
        ->assertForbidden();
});

test('restaurant subscription blade renders mmqr-only flow without manual payment radio options', function () {
    $ctx = seedSubscriptionMmqrContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.subscriptions.index'))
        ->assertOk()
        ->assertSee('Confirm & Pay with MMQR', false)
        ->assertSee('MMQR Only', false)
        ->assertSee('mmpayCollection', false)
        ->assertSee('onPaid: () => load()', false)
        ->assertDontSee('Select Payment Method', false)
        ->assertDontSee('Mobile wallet transfer verified by admin', false)
        ->assertDontSee('onPaid: () => loadAll()', false);
});
