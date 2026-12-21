<?php

use App\Models\SmsOtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function createSmsOtp(string $phone, string $code = '1234', array $overrides = []): SmsOtpCode
{
    return SmsOtpCode::create(array_merge([
        'phone' => $phone,
        'role' => 'customer',
        'code' => Hash::make($code),
        'expires_at' => now()->addMinutes(5),
    ], $overrides));
}

test('sms otp request sends a code and stores it hashed', function () {
    $response = $this->postJson(route('sms-otp.send'), [
        'countryCode' => '+65',
        'phoneNumber' => '8123 4567',
        'role' => 'customer',
    ]);

    $response->assertOk()->assertJson([
        'ok' => true,
        'cooldownSeconds' => 60,
    ]);

    $otp = SmsOtpCode::where('phone', '+6581234567')->first();

    expect($otp)->not->toBeNull()
        ->and($otp->role)->toBe('customer')
        ->and($otp->used_at)->toBeNull()
        ->and($otp->expires_at->isFuture())->toBeTrue();
});

test('sms otp request validates the phone number', function () {
    $response = $this->postJson(route('sms-otp.send'), [
        'countryCode' => '+65',
        'phoneNumber' => '123',
    ]);

    $response->assertStatus(422)->assertJson(['ok' => false]);

    expect(SmsOtpCode::count())->toBe(0);
});

test('sms otp request enforces a resend cooldown per phone', function () {
    $payload = [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'role' => 'customer',
    ];

    $this->postJson(route('sms-otp.send'), $payload)
        ->assertOk()
        ->assertJson(['ok' => true]);

    $second = $this->postJson(route('sms-otp.send'), $payload);

    $second->assertOk()->assertJson(['ok' => false]);
    expect($second->json('cooldownSeconds'))->toBeGreaterThan(0);
    expect(SmsOtpCode::where('phone', '+6581234567')->count())->toBe(1);
});

test('requesting a new code after the cooldown invalidates older codes', function () {
    $payload = [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'role' => 'customer',
    ];

    $this->postJson(route('sms-otp.send'), $payload)->assertJson(['ok' => true]);

    $first = SmsOtpCode::where('phone', '+6581234567')->first();

    $this->travel(61)->seconds();

    $this->postJson(route('sms-otp.send'), $payload)->assertJson(['ok' => true]);

    expect($first->fresh()->used_at)->not->toBeNull();
    expect(SmsOtpCode::where('phone', '+6581234567')->whereNull('used_at')->count())->toBe(1);
});

test('user can verify a valid sms otp code', function () {
    $otp = createSmsOtp('+6581234567', '1234');

    $response = $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '1234',
        'role' => 'customer',
    ]);

    $response->assertOk()->assertJson(['ok' => true]);

    expect($otp->fresh()->used_at)->not->toBeNull()
        ->and($otp->fresh()->verified_at)->not->toBeNull();

    $response->assertSessionHas('sms_otp_verified.phone', '+6581234567');
});

test('user cannot verify with an incorrect sms otp code', function () {
    $otp = createSmsOtp('+6581234567', '1234');

    $response = $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '9999',
    ]);

    $response->assertOk()->assertJson([
        'ok' => false,
        'message' => 'Incorrect verification code. Please check and try again.',
    ]);

    expect($otp->fresh()->attempts)->toBe(1)
        ->and($otp->fresh()->used_at)->toBeNull();
});

test('sms otp code is invalidated after too many incorrect attempts', function () {
    $otp = createSmsOtp('+6581234567', '1234');

    $payload = [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '9999',
    ];

    for ($i = 0; $i < 4; $i++) {
        $this->postJson(route('sms-otp.verify'), $payload)->assertJson(['ok' => false]);
    }

    $last = $this->postJson(route('sms-otp.verify'), $payload);

    $last->assertOk()->assertJson([
        'ok' => false,
        'message' => 'Too many incorrect attempts. Please request a new code.',
    ]);

    expect($otp->fresh()->used_at)->not->toBeNull();

    // Even the correct code no longer works once the attempt limit is hit.
    $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '1234',
    ])->assertJson(['ok' => false]);
});

test('expired sms otp code is rejected', function () {
    $otp = createSmsOtp('+6581234567', '1234', [
        'expires_at' => now()->subMinute(),
    ]);

    $response = $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '1234',
    ]);

    $response->assertOk()->assertJson([
        'ok' => false,
        'expired' => true,
    ]);

    expect($otp->fresh()->used_at)->not->toBeNull();
    $response->assertSessionMissing('sms_otp_verified');
});

test('verification fails when no active code exists', function () {
    $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '1234',
    ])->assertOk()->assertJson(['ok' => false]);
});

test('registration attaches the verified phone number to the new user', function () {
    createSmsOtp('+6581234567', '1234');

    $this->postJson(route('sms-otp.verify'), [
        'countryCode' => '+65',
        'phoneNumber' => '81234567',
        'code' => '1234',
        'role' => 'customer',
    ])->assertJson(['ok' => true]);

    $response = $this->post('/register', [
        'name' => 'Phone User',
        'email' => 'phoneuser@example.com',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'phoneuser@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->phone)->toBe('+6581234567')
        ->and($user->phone_verified_at)->not->toBeNull();
});
