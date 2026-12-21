<?php

use App\Models\OtpCode;
use App\Models\PendingRegistration;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpChallengeService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

test('registration assigns customer role, creates customer profile, and records last login', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->post('/register', [
        'name' => 'Jane Customer',
        'email' => 'jane@example.com',
        'password' => 'Str0ng!Pass1',
        'password_confirmation' => 'Str0ng!Pass1',
    ])->assertRedirect();

    $pending = PendingRegistration::where('email', 'jane@example.com')->firstOrFail();
    $pending->otpCodes()->firstOrFail()->forceFill(['code' => Hash::make('123456')])->save();

    $response = $this->post(route('register.verify.email', $pending->token), [
        'code' => '123456',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'jane@example.com')->firstOrFail();

    expect($user->hasRole('customer'))->toBeTrue()
        ->and($user->customerProfile)->not->toBeNull()
        ->and($user->last_login_at)->not->toBeNull();
});

test('otp login preserves customer role and records last login for existing customer', function () {
    $this->seed(RolePermissionSeeder::class);

    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $existing = User::factory()->create([
        'role_id' => $customerRole->id,
        'email' => 'otpcustomer@example.com',
    ]);

    OtpCode::create([
        'channel' => OtpChallengeService::CHANNEL_EMAIL,
        'purpose' => OtpChallengeService::PURPOSE_LOGIN_EMAIL,
        'destination' => 'otpcustomer@example.com',
        'email' => 'otpcustomer@example.com',
        'user_id' => $existing->id,
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->post(route('otp.verify'), [
        'email' => 'otpcustomer@example.com',
        'code' => '123456',
    ])->assertRedirect(route('dashboard', absolute: false));

    $existing->refresh();

    expect($existing->hasRole('customer'))->toBeTrue()
        ->and($existing->last_login_at)->not->toBeNull();
});

test('suspended user is logged out by account active middleware', function () {
    Route::middleware(['web', 'auth', 'account.active'])->get('/_test/active-only', fn () => 'ok');

    $user = User::factory()->create(['status' => 'suspended']);

    $response = $this->actingAs($user)->get('/_test/active-only');

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('role and permission middleware enforce rbac access', function () {
    $this->seed(RolePermissionSeeder::class);

    Route::middleware(['web', 'auth', 'role:admin'])->get('/_test/admin-role', fn () => 'ok');
    Route::middleware(['web', 'auth', 'permission:users.manage'])->get('/_test/manage-users', fn () => 'ok');

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);

    $this->actingAs($admin)->get('/_test/admin-role')->assertOk();
    $this->actingAs($admin)->get('/_test/manage-users')->assertOk();

    $this->actingAs($customer)->get('/_test/admin-role')->assertForbidden();
    $this->actingAs($customer)->get('/_test/manage-users')->assertForbidden();
});

test('database seeder creates admin and customer accounts idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@apexsynergy.test')->firstOrFail();
    $customer = User::where('email', 'test@example.com')->firstOrFail();

    expect($admin->hasRole('admin'))->toBeTrue()
        ->and($customer->hasRole('customer'))->toBeTrue()
        ->and($customer->customerProfile)->not->toBeNull();
});
