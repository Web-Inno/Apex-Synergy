<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($user->isDirty()) {
            DB::transaction(function () use ($request, $user, $oldValues) {
                $user->save();

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'profile.updated',
                    'module' => 'profile',
                    'auditable_type' => User::class,
                    'auditable_id' => $user->id,
                    'old_values' => $oldValues,
                    'new_values' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            });
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $snapshot = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];

        Auth::logout();

        DB::transaction(function () use ($request, $user, $snapshot) {
            $user->delete();

            AuditLog::create([
                'user_id' => null,
                'action' => 'profile.deleted',
                'module' => 'profile',
                'auditable_type' => User::class,
                'auditable_id' => $snapshot['id'],
                'old_values' => $snapshot,
                'new_values' => null,
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
