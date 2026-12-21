<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('guests cannot update or delete profiles', function () {
    $user = User::factory()->create();

    $this->patch('/profile', [
        'name' => 'Guest Update',
        'email' => 'guest@example.com',
    ])->assertRedirect('/login');

    $this->delete('/profile', [
        'password' => 'password',
    ])->assertRedirect('/login');

    $this->assertNotNull($user->fresh());
    $this->assertSame(0, \App\Models\AuditLog::query()->count());
});

test('profile update creates an audit log entry', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
    ]);

    $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $log = \App\Models\AuditLog::query()->where('action', 'profile.updated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($user->id)
        ->and($log->module)->toBe('profile')
        ->and($log->auditable_type)->toBe(\App\Models\User::class)
        ->and($log->auditable_id)->toBe($user->id)
        ->and($log->old_values['name'])->toBe('Old Name')
        ->and($log->old_values['email'])->toBe('old@example.com')
        ->and($log->new_values['name'])->toBe('New Name')
        ->and($log->new_values['email'])->toBe('new@example.com')
        ->and($log->new_values['email_verified_at'])->toBeNull()
        ->and($log->ip_address)->not->toBeNull();
});

test('account deletion creates an audit log entry with the user snapshot', function () {
    $user = User::factory()->create([
        'name' => 'Delete Me',
        'email' => 'delete@example.com',
    ]);

    $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $log = \App\Models\AuditLog::query()->where('action', 'profile.deleted')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBeNull()
        ->and($log->module)->toBe('profile')
        ->and($log->auditable_type)->toBe(\App\Models\User::class)
        ->and($log->auditable_id)->toBe($user->id)
        ->and($log->old_values['id'])->toBe($user->id)
        ->and($log->old_values['name'])->toBe('Delete Me')
        ->and($log->old_values['email'])->toBe('delete@example.com')
        ->and($log->new_values)->toBeNull();
});

test('profile update is rate limited', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Name '.$i,
                'email' => $user->email,
            ])
            ->assertRedirect('/profile');
    }

    $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Throttled',
            'email' => $user->email,
        ])
        ->assertStatus(429);
});

test('account deletion is rate limited', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/profile');
    }

    $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'password',
        ])
        ->assertStatus(429);

    $this->assertNotNull($user->fresh());
});
