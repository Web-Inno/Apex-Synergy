<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ContactNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        abort_unless($provider === 'google', 404);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider, ContactNormalizer $normalizer): RedirectResponse
    {
        abort_unless($provider === 'google', 404);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            Log::error('Google OAuth callback failed', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Unable to sign in with Google. Please try again.']);
        }

        $rawEmail = $socialUser->getEmail();

        if (! $rawEmail) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Google did not return an email address for this account.']);
        }

        $email = $normalizer->normalizeEmail($rawEmail);
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if (in_array($existingUser->status, ['suspended', 'deactivated'], true)) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Your account is currently '.$existingUser->status.'. Please contact support.']);
            }

            if ($existingUser->isLocked()) {
                $seconds = max(1, (int) now()->diffInSeconds($existingUser->locked_until, false));

                return redirect()
                    ->route('login')
                    ->withErrors(['email' => trans('auth.throttle', [
                        'seconds' => $seconds,
                        'minutes' => (int) ceil($seconds / 60),
                    ])]);
            }

            $existingUser->forceFill([
                'name' => $existingUser->name ?: ($socialUser->getName() ?: $socialUser->getNickname() ?: 'User'),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
                'email_verified_at' => $existingUser->email_verified_at ?? now(),
            ])->save();

            $user = $existingUser;
        } else {
            $user = User::create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
                'email' => $email,
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->ensureCustomerRoleAndProfile();
        }

        $user->clearFailedLogins();
        $user->recordLogin();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute(), absolute: false));
    }
}
