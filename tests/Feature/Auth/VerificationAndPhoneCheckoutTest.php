<?php

use App\Contracts\SmsSender;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\PendingRegistration;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\OtpChallengeService;
use App\Services\Sms\FakeSmsSender;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function setupCheckoutPhoneFixture(?string $verifiedPhone = null): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => $verifiedPhone,
        'phone_verified_at' => $verifiedPhone ? now() : null,
    ]);

    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Phone Kitchen',
        'slug' => 'phone-kitchen',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Phone Branch',
        'slug' => 'phone-branch',
        'phone' => '09500111223',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create(['restaurant_profile_id' => $restaurant->id, 'name' => 'Mains']);
    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Bowl',
        'base_price' => 4000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    return compact('customer', 'branch', 'item');
}

test('customer can add and verify account phone, and checkout enforces recipient phone verification without clearing cart', function () {
    $fakeSms = new FakeSmsSender;
    app()->instance(SmsSender::class, $fakeSms);

    $ctx = setupCheckoutPhoneFixture(null);

    // Add item to cart
    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    // Checkout without verified phone fails and preserves cart
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => '123 Road',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertStatus(422)
        ->assertJsonPath('requires_phone_verification', true)
        ->assertJsonPath('verification_phone', '+959111222333');

    expect(Cart::where('user_id', $ctx['customer']->id)->exists())->toBeTrue()
        ->and(Order::count())->toBe(0);

    // Customer verifies account phone via account settings SMS OTP
    $this->actingAs($ctx['customer'])
        ->postJson(route('account.phone.otp'), ['phone' => '09111222333'])
        ->assertOk();

    $acctCode = $fakeSms->lastCodeFor('+959111222333');
    $this->actingAs($ctx['customer'])
        ->postJson(route('account.phone.verify'), [
            'phone' => '09111222333',
            'code' => $acctCode,
        ])
        ->assertOk()
        ->assertJsonPath('phone', '+959111222333');

    // Checkout using verified account phone now succeeds
    $firstOrderId = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => '123 Road',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated()
        ->json('data.id');

    // Cancel the first order before placing a second order
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $firstOrderId))
        ->assertOk();

    // Add another item, but use a DIFFERENT recipient phone -> must verify that recipient phone
    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Bob',
            'recipient_phone' => '09444555666',
            'delivery_address' => '456 Road',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertStatus(422)
        ->assertJsonPath('requires_phone_verification', true);

    // Verify recipient phone and resume checkout
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.phone-otp.send'), ['phone' => '09444555666'])
        ->assertOk();

    $recipientCode = $fakeSms->lastCodeFor('+959444555666');
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.phone-otp.verify'), [
            'phone' => '09444555666',
            'code' => $recipientCode,
        ])
        ->assertOk();

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Bob',
            'recipient_phone' => '09444555666',
            'delivery_address' => '456 Road',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated();
});

test('changing saved address phone invalidates prior phone verification', function () {
    $ctx = setupCheckoutPhoneFixture('+959111222333');

    $address = CustomerAddress::create([
        'user_id' => $ctx['customer']->id,
        'label' => 'Home',
        'recipient_name' => 'Alice',
        'contact_phone' => '+959111222333',
        'phone_verified_at' => now(),
        'address_line' => '123 Road',
        'city' => 'Yangon',
        'latitude' => 16.805,
        'longitude' => 96.15,
    ]);

    $this->actingAs($ctx['customer'])
        ->patchJson(route('addresses.update', $address), [
            'contact_phone' => '09888777666',
        ])
        ->assertOk();

    expect($address->refresh()->phone_verified_at)->toBeNull()
        ->and($address->contact_phone)->toBe('+959888777666');
});

test('otp challenges reject purpose mismatches, over-attempts, and reuse', function () {
    $user = User::factory()->create(['email' => 'otp@example.com']);
    $service = app(OtpChallengeService::class);

    $otp = OtpCode::create([
        'channel' => OtpChallengeService::CHANNEL_SMS,
        'purpose' => OtpChallengeService::PURPOSE_ACCOUNT_PHONE_CHANGE,
        'destination' => '+959111222333',
        'user_id' => $user->id,
        'code' => Hash::make('123456'),
        'attempts' => 0,
        'max_attempts' => 3,
        'expires_at' => now()->addMinutes(5),
    ]);

    // Wrong purpose rejected
    expect($service->verify(
        OtpChallengeService::CHANNEL_SMS,
        OtpChallengeService::PURPOSE_ORDER_RECIPIENT_PHONE,
        '+959111222333',
        '123456',
        $user->id
    ))->toBeFalse();

    // 3 wrong attempts lock out the challenge
    for ($i = 0; $i < 3; $i++) {
        expect($service->verify(
            OtpChallengeService::CHANNEL_SMS,
            OtpChallengeService::PURPOSE_ACCOUNT_PHONE_CHANGE,
            '+959111222333',
            '999999',
            $user->id
        ))->toBeFalse();
    }

    expect($otp->refresh()->used_at)->not->toBeNull();

    // Even the real code fails once max attempts exhausted
    expect($service->verify(
        OtpChallengeService::CHANNEL_SMS,
        OtpChallengeService::PURPOSE_ACCOUNT_PHONE_CHANGE,
        '+959111222333',
        '123456',
        $user->id
    ))->toBeFalse();
});

test('client-supplied role cannot elevate privileges on customer registration and suspended or locked accounts are blocked across login methods', function () {
    $this->seed(RolePermissionSeeder::class);

    // Client sends role=admin on /register -> ignored, pending is strictly customer
    $this->post('/register', [
        'name' => 'Attacker',
        'email' => 'attacker@example.com',
        'role' => 'admin',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
    ])->assertRedirect();

    $pending = PendingRegistration::where('email', 'attacker@example.com')->firstOrFail();
    expect($pending->role_slug)->toBe('customer');

    // Suspended user blocked across password, email OTP, and Google
    $suspended = User::factory()->create([
        'email' => 'suspended@example.com',
        'status' => 'suspended',
    ]);

    $this->post('/login', [
        'email' => $suspended->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('otp.send'), ['email' => $suspended->email]);
    expect(OtpCode::where('user_id', $suspended->id)->exists())->toBeFalse();

    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getEmail')->andReturn($suspended->email);
    $socialiteUser->shouldReceive('getName')->andReturn('Suspended');
    $socialiteUser->shouldReceive('getNickname')->andReturn(null);
    $socialiteUser->shouldReceive('getId')->andReturn('g-susp');
    $socialiteUser->shouldReceive('getAvatar')->andReturn(null);
    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($socialiteUser);

    $this->get(route('social.callback', 'google'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('customer profile displays phone verification ui and generic profile update cannot alter verified phone', function () {
    $fakeSms = new FakeSmsSender;
    app()->instance(SmsSender::class, $fakeSms);

    $user = User::factory()->create([
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Phone Number Verification')
        ->assertSee('+959111222333')
        ->assertSee('Verified');

    // Generic profile update ignores phone changes and preserves verified phone
    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'phone' => '+959999888777',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->phone)->toBe('+959111222333')
        ->and($user->phone_verified_at)->not->toBeNull();
});
