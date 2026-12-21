<?php

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpChallengeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users must verify email otp after entering valid login credentials', function () {
    Mail::fake();
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('otp.verify.form', ['email' => $user->email]));

    $otp = OtpCode::where('channel', OtpChallengeService::CHANNEL_EMAIL)
        ->where('purpose', OtpChallengeService::PURPOSE_LOGIN_EMAIL)
        ->where('user_id', $user->id)
        ->whereNull('used_at')
        ->firstOrFail();

    $otp->forceFill(['code' => Hash::make('123456')])->save();

    $verifyResponse = $this->post(route('otp.verify'), [
        'email' => $user->email,
        'code' => '123456',
    ]);

    $this->assertAuthenticated();
    $verifyResponse->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
