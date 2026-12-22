<?php

use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\VoucherUsage;
use App\Services\Campaigns\VoucherCheckoutService;
use App\Services\Campaigns\VoucherClaimService;
use App\Services\Campaigns\VoucherLifecycleService;
use Database\Seeders\RolePermissionSeeder;

function setupVoucherClaimTestContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $restaurantRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $c1 = User::factory()->create(['role_id' => $customerRole->id]);
    $c2 = User::factory()->create(['role_id' => $customerRole->id]);
    $c3 = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $restaurantRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl',
        'phone' => '09500000001',
        'email' => 'golden@example.test',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Golden Main',
        'slug' => 'golden-main',
        'phone' => '09500000011',
        'address' => '123 Main Rd',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.805,
        'longitude' => 96.15,
        'delivery_radius_km' => 10,
        'is_main' => true,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    return compact('admin', 'c1', 'c2', 'c3', 'restaurant', 'branch');
}

function makeOrderForVoucherTest(User $customer, RestaurantBranch $branch, string $num): Order
{
    return Order::create([
        'order_number' => $num,
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'recipient_name' => $customer->name,
        'recipient_phone' => '09111111111',
        'delivery_address' => '123 Test St',
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'discount_amount' => 0,
        'total_amount' => 12000,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'unpaid',
        'order_status' => 'pending',
        'placed_at' => now(),
    ]);
}

test('1-5: multi-customer claim, duplicate claim blocked, total claim limit, single-customer voucher, and unlimited claim limit', function () {
    $ctx = setupVoucherClaimTestContext();

    // 1. Multiple customers claiming same voucher (total claim limit = 2)
    $voucher = Voucher::create([
        'code' => 'WELCOME20',
        'name' => 'Welcome 20%',
        'discount_type' => 'percentage',
        'discount_value' => 20,
        'claim_limit' => 2,
        'per_customer_claim_limit' => 1,
        'allow_multiple_customers' => true,
        'requires_claim' => true,
        'usage_limit' => 50,
        'per_user_limit' => 1,
        'is_active' => true,
    ]);

    $this->actingAs($ctx['c1'])->postJson(route('customer.vouchers.claim'), ['code' => 'WELCOME20'])->assertCreated();
    $this->actingAs($ctx['c2'])->postJson(route('customer.vouchers.claim'), ['code' => 'WELCOME20'])->assertCreated();

    // 2. Same customer claiming twice is blocked
    $this->actingAs($ctx['c1'])->postJson(route('customer.vouchers.claim'), ['code' => 'WELCOME20'])->assertStatus(422);

    // 3. Total claim limit reached blocks 3rd customer
    $this->actingAs($ctx['c3'])->postJson(route('customer.vouchers.claim'), ['code' => 'WELCOME20'])->assertStatus(422);

    expect(VoucherClaim::where('voucher_id', $voucher->id)->count())->toBe(2)
        ->and(VoucherUsage::where('voucher_id', $voucher->id)->count())->toBe(0);

    // 4. Single-customer-only voucher
    Voucher::create([
        'code' => 'VIPONE',
        'name' => 'Single Customer VIP',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'claim_limit' => 1,
        'allow_multiple_customers' => false,
        'requires_claim' => true,
        'is_active' => true,
    ]);

    $this->actingAs($ctx['c1'])->postJson(route('customer.vouchers.claim'), ['code' => 'VIPONE'])->assertCreated();
    $this->actingAs($ctx['c2'])->postJson(route('customer.vouchers.claim'), ['code' => 'VIPONE'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'This voucher has already been claimed by another customer.');

    // 5. Unlimited claim limit (claim_limit = null)
    Voucher::create([
        'code' => 'OPENALL',
        'name' => 'Unlimited Claims',
        'discount_type' => 'fixed',
        'discount_value' => 1000,
        'claim_limit' => null,
        'allow_multiple_customers' => true,
        'requires_claim' => false,
        'is_active' => true,
    ]);

    $this->actingAs($ctx['c1'])->postJson(route('customer.vouchers.claim'), ['code' => 'OPENALL'])->assertCreated();
    $this->actingAs($ctx['c2'])->postJson(route('customer.vouchers.claim'), ['code' => 'OPENALL'])->assertCreated();
    $this->actingAs($ctx['c3'])->postJson(route('customer.vouchers.claim'), ['code' => 'OPENALL'])->assertCreated();
});

test('6-12 & 15: claiming vs redemption separation, required vs optional claim, limits, and released reservation restoring capacity', function () {
    $ctx = setupVoucherClaimTestContext();
    $checkout = app(VoucherCheckoutService::class);
    $lifecycle = app(VoucherLifecycleService::class);
    $claimService = app(VoucherClaimService::class);

    $vReq = Voucher::create([
        'code' => 'CLAIMFIRST',
        'name' => 'Claim Required Voucher',
        'discount_type' => 'fixed',
        'discount_value' => 2000,
        'claim_limit' => 10,
        'allow_multiple_customers' => true,
        'requires_claim' => true,
        'usage_limit' => 2,
        'per_user_limit' => 1,
        'is_active' => true,
    ]);

    // 8. Redemption without claiming when claiming is required -> blocked
    expect(fn () => $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c1'], $ctx['branch'], 10000, 2000))
        ->toThrow(InvalidArgumentException::class, 'You must claim this voucher before using it at checkout.');

    // 6. Claiming without redeeming -> wallet shows 'available', NOT 'used', and 0 usages
    $claimService->claim('CLAIMFIRST', $ctx['c1']);
    $claimService->claim('CLAIMFIRST', $ctx['c2']);
    $claimService->claim('CLAIMFIRST', $ctx['c3']);

    $wallet1 = $claimService->walletForCustomer($ctx['c1']);
    expect($wallet1[0]['wallet_status'])->toBe(VoucherClaimService::WALLET_AVAILABLE)
        ->and($wallet1[0]['redeemed_count'])->toBe(0);

    // 7. Claiming followed by reservation -> wallet shows 'reserved' -> redemption -> wallet shows 'used'
    $calc1 = $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c1'], $ctx['branch'], 10000, 2000);
    $order1 = makeOrderForVoucherTest($ctx['c1'], $ctx['branch'], 'ORD-V1');
    $checkout->reserveForOrder($order1, $ctx['c1'], $calc1);

    expect($claimService->walletForCustomer($ctx['c1'])[0]['wallet_status'])->toBe(VoucherClaimService::WALLET_RESERVED);

    $lifecycle->redeemForOrder($order1);
    expect($claimService->walletForCustomer($ctx['c1'])[0]['wallet_status'])->toBe(VoucherClaimService::WALLET_USED);

    // 11. Customer redemption limit reached
    expect(fn () => $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c1'], $ctx['branch'], 10000, 2000))
        ->toThrow(InvalidArgumentException::class, 'You have already reached the usage limit for this voucher.');

    // 10. Second customer reserves -> total redemption limit (2) is now reached
    $calc2 = $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c2'], $ctx['branch'], 10000, 2000);
    $order2 = makeOrderForVoucherTest($ctx['c2'], $ctx['branch'], 'ORD-V2');
    $checkout->reserveForOrder($order2, $ctx['c2'], $calc2);

    // 12. Total redemption limit reached blocks 3rd customer
    expect(fn () => $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c3'], $ctx['branch'], 10000, 2000))
        ->toThrow(InvalidArgumentException::class, 'Voucher redemption limit has been reached.');

    // 15. Releasing order2 restores capacity so c3 can now redeem
    $lifecycle->releaseForOrder($order2, 'Customer cancelled');
    $calc3 = $checkout->validateAndCalculate('CLAIMFIRST', $ctx['c3'], $ctx['branch'], 10000, 2000);
    expect($calc3['discount_amount'])->toBe(2000.0);

    // 9. Redemption without claiming when claiming is optional
    Voucher::create([
        'code' => 'PUBLIC10',
        'name' => 'Public Optional Claim',
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'allow_multiple_customers' => true,
        'requires_claim' => false,
        'usage_limit' => null,
        'per_user_limit' => null,
        'is_active' => true,
    ]);

    $calcPub = $checkout->validateAndCalculate('PUBLIC10', $ctx['c3'], $ctx['branch'], 10000, 2000);
    expect($calcPub['discount_amount'])->toBe(1000.0);

    // Admin claims & usage reporting endpoint
    $report = $this->actingAs($ctx['admin'])
        ->getJson(route('admin.vouchers.claims', $vReq))
        ->assertOk();

    expect($report->json('data.stats.total_successful_claims'))->toBe(3)
        ->and($report->json('data.stats.remaining_claim_slots'))->toBe(7)
        ->and($report->json('data.stats.total_redeemed_usages'))->toBe(1)
        ->and($report->json('data.stats.total_released_usages'))->toBe(1)
        ->and($report->json('data.stats.remaining_redemption_slots'))->toBe(1);
});

test('13-14: concurrent-style claim and redemption attempts never exceed configured limits', function () {
    $ctx = setupVoucherClaimTestContext();
    $claimService = app(VoucherClaimService::class);
    $checkout = app(VoucherCheckoutService::class);

    $voucher = Voucher::create([
        'code' => 'RACE1',
        'name' => 'Tight Limit Voucher',
        'discount_type' => 'fixed',
        'discount_value' => 1500,
        'claim_limit' => 1,
        'allow_multiple_customers' => true,
        'requires_claim' => true,
        'usage_limit' => 1,
        'per_user_limit' => 1,
        'is_active' => true,
    ]);

    // Attempt back-to-back claims by 3 customers for claim_limit=1
    $claimSuccesses = 0;
    foreach ([$ctx['c1'], $ctx['c2'], $ctx['c3']] as $cust) {
        try {
            $claimService->claim('RACE1', $cust);
            $claimSuccesses++;
        } catch (InvalidArgumentException) {
        }
    }
    expect($claimSuccesses)->toBe(1)
        ->and(VoucherClaim::where('voucher_id', $voucher->id)->count())->toBe(1);

    // Attempt back-to-back reservations for usage_limit=1
    $reserveSuccesses = 0;
    for ($i = 1; $i <= 3; $i++) {
        try {
            $calc = $checkout->validateAndCalculate('RACE1', $ctx['c1'], $ctx['branch'], 10000, 2000);
            $order = makeOrderForVoucherTest($ctx['c1'], $ctx['branch'], "ORD-RACE-{$i}");
            $checkout->reserveForOrder($order, $ctx['c1'], $calc);
            $reserveSuccesses++;
        } catch (InvalidArgumentException) {
        }
    }
    expect($reserveSuccesses)->toBe(1)
        ->and(VoucherUsage::where('voucher_id', $voucher->id)->whereIn('status', ['reserved', 'redeemed'])->count())->toBe(1);
});
