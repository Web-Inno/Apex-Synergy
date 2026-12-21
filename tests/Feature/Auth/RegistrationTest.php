<?php

use App\Models\PendingRegistration;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new customer registration requires email otp verification before creating account or logging in', function () {
    $this->seed(RolePermissionSeeder::class);
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
    ]);

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();

    $pending = PendingRegistration::where('email', 'test@example.com')->firstOrFail();
    $response->assertRedirect(route('register.verify.show', ['token' => $pending->token], absolute: false));

    $otp = $pending->otpCodes()->firstOrFail();
    $otp->forceFill(['code' => Hash::make('123456')])->save();

    $verifyResponse = $this->post(route('register.verify.email', $pending->token), [
        'code' => '123456',
    ]);

    $this->assertAuthenticated();
    $verifyResponse->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->hasRole('customer'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});
