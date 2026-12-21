<?php

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpChallengeService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('weak passwords are rejected on customer registration', function (string $weakPassword) {
    $response = $this->post('/register', [
        'name' => 'Weak User',
        'email' => 'weak@example.com',
        'password' => $weakPassword,
        'password_confirmation' => $weakPassword,
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertGuest();
})->with([
    'all lowercase' => 'password',
    'no uppercase' => 'str0ng!pass1',
    'no number' => 'Strong!Password',
    'no symbol' => 'StrongPass123',
    'too short' => 'St1!a',
]);

test('weak passwords are rejected on partner registration', function () {
    $this->seed(RolePermissionSeeder::class);

    $response = $this->post(route('register.delivery-partner.store'), [
        'name' => 'Biker Weak',
        'email' => 'weakbiker@example.com',
        'phone' => '09999888777',
        'password' => 'password',
        'password_confirmation' => 'password',
        'vehicle_type' => 'bicycle',
        'nrc_number' => '12/BaHaNa(N)123456',
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertGuest();
});

test('weak passwords are rejected on password update', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertSessionHasErrorsIn('updatePassword', 'password');
});

test('five failed login attempts lock account persistently in database', function () {
    Event::fake([Lockout::class]);

    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $user->refresh();

    expect($user->failed_login_attempts)->toBe(5)
        ->and($user->locked_until)->not->toBeNull()
        ->and($user->isLocked())->toBeTrue();

    Event::assertDispatched(Lockout::class);

    // Even with the correct password from a different IP, the DB lock blocks login
    $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('successful login clears failed login attempts and lock', function () {
    Mail::fake();

    $user = User::factory()->create([
        'failed_login_attempts' => 3,
        'locked_until' => null,
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('otp.verify.form', ['email' => $user->email]));

    $otp = OtpCode::where('channel', OtpChallengeService::CHANNEL_EMAIL)
        ->where('purpose', OtpChallengeService::PURPOSE_LOGIN_EMAIL)
        ->where('user_id', $user->id)
        ->whereNull('used_at')
        ->firstOrFail();
    $otp->forceFill(['code' => Hash::make('123456')])->save();

    $this->post(route('otp.verify'), [
        'email' => $user->email,
        'code' => '123456',
    ]);

    $this->assertAuthenticatedAs($user);

    $user->refresh();
    expect($user->failed_login_attempts)->toBe(0)
        ->and($user->locked_until)->toBeNull();
});
