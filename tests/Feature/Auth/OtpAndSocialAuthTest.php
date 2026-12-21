<?php

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

test('otp request screen can be rendered', function () {
    $response = $this->get(route('otp.request'));

    $response->assertStatus(200);
});

test('user can request an email otp code', function () {
    Mail::fake();

    $response = $this->post(route('otp.send'), [
        'email' => 'student@example.com',
    ]);

    $response->assertRedirect(route('otp.verify.form', ['email' => 'student@example.com']));
    expect(OtpCode::where('email', 'student@example.com')->whereNull('used_at')->exists())->toBeTrue();
});

test('user can login with a valid otp code', function () {
    OtpCode::create([
        'email' => 'otpuser@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $response = $this->post(route('otp.verify'), [
        'email' => 'otpuser@example.com',
        'code' => '123456',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'otpuser@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(OtpCode::where('email', 'otpuser@example.com')->whereNotNull('used_at')->exists())->toBeTrue();
});

test('user cannot login with an invalid otp code', function () {
    OtpCode::create([
        'email' => 'otpuser@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $response = $this->post(route('otp.verify'), [
        'email' => 'otpuser@example.com',
        'code' => '654321',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('code');
});

test('user cannot login with an expired otp code', function () {
    OtpCode::create([
        'email' => 'expired@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->subMinute(),
    ]);

    $response = $this->post(route('otp.verify'), [
        'email' => 'expired@example.com',
        'code' => '123456',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('code');
});

test('google callback creates and logs in user', function () {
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
