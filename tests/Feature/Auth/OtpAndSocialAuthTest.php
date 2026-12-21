<?php

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Stub the Google driver with the given identity.
 */
function fakeGoogleUser(
    string $email = 'googleuser@example.com',
    string $id = 'google-12345',
    string $name = 'Google User',
    ?string $avatar = 'https://example.com/avatar.png',
): void {
    $socialiteUser = Mockery::mock(SocialiteUser::class);
    $socialiteUser->shouldReceive('getEmail')->andReturn($email);
    $socialiteUser->shouldReceive('getName')->andReturn($name);
    $socialiteUser->shouldReceive('getNickname')->andReturn(null);
    $socialiteUser->shouldReceive('getId')->andReturn($id);
    $socialiteUser->shouldReceive('getAvatar')->andReturn($avatar);

    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('redirectUrl')->andReturnSelf();
    $provider->shouldReceive('user')->andReturn($socialiteUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
}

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
    fakeGoogleUser();

    $response = $this->get(route('social.callback', 'google'));

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'googleuser@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->provider)->toBe('google')
        ->and($user->provider_id)->toBe('google-12345')
        ->and($user->status)->toBe('active')
        ->and($user->last_login_at)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull();
});

test('google callback preserves an existing display name and avatar', function () {
    $user = User::factory()->create([
        'email' => 'existing@example.com',
        'name' => 'Chosen Name',
        'avatar' => 'https://example.com/mine.png',
    ]);

    fakeGoogleUser(
        email: 'existing@example.com',
        id: 'google-999',
        name: 'Google Name',
        avatar: 'https://example.com/google.png',
    );

    $this->get(route('social.callback', 'google'))
        ->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();

    expect($user->name)->toBe('Chosen Name')
        ->and($user->avatar)->toBe('https://example.com/mine.png')
        ->and($user->provider)->toBe('google')
        ->and($user->provider_id)->toBe('google-999');
});

test('google callback matches an existing account by provider id after an email change', function () {
    $user = User::factory()->create([
        'email' => 'old-address@example.com',
        'provider' => 'google',
        'provider_id' => 'google-777',
    ]);

    fakeGoogleUser(email: 'new-address@example.com', id: 'google-777');

    $this->get(route('social.callback', 'google'))
        ->assertRedirect(route('dashboard', absolute: false));

    expect(User::count())->toBe(1)
        ->and($user->fresh()->email)->toBe('old-address@example.com');
});

test('google callback refuses a suspended account', function () {
    User::factory()->create([
        'email' => 'blocked@example.com',
        'status' => 'suspended',
    ]);

    fakeGoogleUser(email: 'blocked@example.com', id: 'google-555');

    $this->get(route('social.callback', 'google'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('google redirect derives the callback uri from the request host', function () {
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('redirectUrl')
        ->once()
        ->with('https://app.example.test/auth/google/callback')
        ->andReturnSelf();
    $provider->shouldReceive('redirect')
        ->once()
        ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    $this->get('https://app.example.test/auth/google/redirect')->assertRedirect();
});

test('unsupported social provider returns 404', function () {
    $this->get(route('social.redirect', 'unknown'))->assertNotFound();
    $this->get(route('social.callback', 'unknown'))->assertNotFound();
});
