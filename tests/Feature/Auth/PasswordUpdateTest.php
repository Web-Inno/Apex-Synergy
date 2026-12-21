<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'Str0ng!NewPass1',
            'password_confirmation' => 'Str0ng!NewPass1',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertTrue(Hash::check('Str0ng!NewPass1', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'Str0ng!NewPass1',
            'password_confirmation' => 'Str0ng!NewPass1',
        ]);

    $response
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/profile');
});

test('password update creates an audit log entry without sensitive data', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'Str0ng!NewPass1',
            'password_confirmation' => 'Str0ng!NewPass1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $log = \App\Models\AuditLog::query()->where('action', 'password.updated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($user->id)
        ->and($log->module)->toBe('auth')
        ->and($log->auditable_id)->toBe($user->id)
        ->and($log->old_values)->toBeNull()
        ->and($log->new_values)->toBeNull()
        ->and($log->ip_address)->not->toBeNull();
});

test('password update is rate limited', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'Str0ng!NewPass1',
                'password_confirmation' => 'Str0ng!NewPass1',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }

    $this
        ->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'Str0ng!NewPass1',
            'password_confirmation' => 'Str0ng!NewPass1',
        ])
        ->assertStatus(429);
});
