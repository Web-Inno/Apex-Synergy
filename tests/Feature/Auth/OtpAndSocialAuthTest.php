<?php

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpChallengeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

test('otp request screen can be rendered', function () {
    $response = $this->get(route('otp.request'));

    $response->assertStatus(200);
});

test('existing user can request and verify an email otp login code', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'otpuser@example.com']);

    $response = $this->post(route('otp.send'), [
        'email' => 'otpuser@example.com',
    ]);

    $response->assertRedirect(route('otp.verify.form', ['email' => 'otpuser@example.com']));

    $otp = OtpCode::where('channel', 'email')
        ->where('purpose', OtpChallengeService::PURPOSE_LOGIN_EMAIL)
        ->where('destination', 'otpuser@example.com')
        ->where('user_id', $user->id)
        ->whereNull('used_at')
        ->firstOrFail();

    $otp->forceFill(['code' => Hash::make('123456')])->save();

    $verifyResponse = $this->post(route('otp.verify'), [
        'email' => 'otpuser@example.com',
        'code' => '123456',
    ]);

    $this->assertAuthenticatedAs($user);
    $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    expect($otp->refresh()->used_at)->not->toBeNull();
});

test('unknown email otp login does not create an account or issue an otp', function () {
    Mail::fake();

    $response = $this->post(route('otp.send'), [
        'email' => 'unknown@example.com',
    ]);

    $response->assertRedirect(route('otp.verify.form', ['email' => 'unknown@example.com']));
    expect(OtpCode::where('destination', 'unknown@example.com')->exists())->toBeFalse()
        ->and(User::where('email', 'unknown@example.com')->exists())->toBeFalse();

    $this->post(route('otp.verify'), [
        'email' => 'unknown@example.com',
        'code' => '123456',
    ])->assertSessionHasErrors('code');

    $this->assertGuest();
    expect(User::where('email', 'unknown@example.com')->exists())->toBeFalse();
});

test('user cannot login with an invalid or expired otp code', function () {
    $user = User::factory()->create(['email' => 'otpfail@example.com']);

    OtpCode::create([
        'channel' => 'email',
        'purpose' => OtpChallengeService::PURPOSE_LOGIN_EMAIL,
        'destination' => 'otpfail@example.com',
        'email' => 'otpfail@example.com',
        'user_id' => $user->id,
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->post(route('otp.verify'), [
        'email' => 'otpfail@example.com',
        'code' => '654321',
    ])->assertSessionHasErrors('code');
    $this->assertGuest();

    OtpCode::where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

    $this->post(route('otp.verify'), [
        'email' => 'otpfail@example.com',
        'code' => '123456',
    ])->assertSessionHasErrors('code');
    $this->assertGuest();
});

test('google callback creates and logs in customer user', function () {
    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getEmail')->andReturn('googleuser@example.com');
    $socialiteUser->shouldReceive('getName')->andReturn('Google User');
    $socialiteUser->shouldReceive('getNickname')->andReturn(null);
    $socialiteUser->shouldReceive('getId')->andReturn('google-12345');
    $socialiteUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($socialiteUser);

    $response = $this->get(route('social.callback', 'google'));

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'googleuser@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->provider)->toBe('google')
        ->and($user->provider_id)->toBe('google-12345')
        ->and($user->email_verified_at)->not->toBeNull();
});

test('unsupported social provider returns 404', function () {
    $this->get(route('social.redirect', 'unknown'))->assertNotFound();
    $this->get(route('social.callback', 'unknown'))->assertNotFound();
});
