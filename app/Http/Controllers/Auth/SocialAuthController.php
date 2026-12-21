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
use Laravel\Socialite\Two\AbstractProvider;
use Throwable;

class SocialAuthController extends Controller
{
    /**
     * Providers this application accepts.
     *
     * @var list<string>
     */
    private const PROVIDERS = ['google'];

    public function redirect(string $provider): RedirectResponse
    {
        $this->ensureSupported($provider);

        // Logged so you can compare this value byte-for-byte with the
        // "Authorized redirect URIs" list in the Google Cloud Console.
        Log::debug('Redirecting to OAuth provider', [
            'provider' => $provider,
            'redirect_uri' => $this->redirectUri($provider),
        ]);

        return $this->driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider, ContactNormalizer $normalizer): RedirectResponse
    {
        $this->ensureSupported($provider);

        try {
            $socialUser = $this->driver($provider)->user();
        } catch (Throwable $e) {
            Log::error('OAuth callback failed', [
                'provider' => $provider,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'redirect_uri' => $this->redirectUri($provider),
                'provider_error' => $request->query('error'),
                'has_state' => $request->has('state'),
            ]);

            return $this->failed('Unable to sign in with Google. Please try again.');
        }

        $rawEmail = $socialUser->getEmail();

        if (! $rawEmail) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Google did not return an email address for this account.']);
        }

        $email = $normalizer->normalizeEmail($rawEmail);
        $existingUser = $this->findUser($provider, (string) $socialUser->getId(), $email);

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
                'avatar' => $existingUser->avatar ?: $socialUser->getAvatar(),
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

    /**
     * Resolve the account for an incoming OAuth identity.
     *
     * Order matters:
     *   1. provider + provider_id — the stable identity. Survives an email
     *      change at Google without creating a duplicate account.
     *   2. email — links an existing password account to Google sign-in.
     *      Google always returns a verified email, so this is safe.
     */
    private function findUser(string $provider, string $providerId, string $email): ?User
    {
        return User::query()
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first()
            ?? User::query()->where('email', $email)->first();
    }

    /**
     * Build the driver with an explicit redirect URI.
     *
     * The URI is derived from the current request rather than pinned in
     * .env. This guarantees the callback lands on the exact same origin
     * that started the flow, so the OAuth "state" survives in the session.
     */
    private function driver(string $provider): AbstractProvider
    {
        /** @var AbstractProvider $driver */
        $driver = Socialite::driver($provider);

        return $driver->redirectUrl($this->redirectUri($provider));
    }

    /**
     * Resolve the callback URI.
     *
     * Set GOOGLE_REDIRECT_URI only when you must pin the URL (e.g. behind
     * a proxy that rewrites the host). Otherwise it is derived per request.
     */
    private function redirectUri(string $provider): string
    {
        return config('services.google.redirect')
            ?: route('social.callback', ['provider' => $provider]);
    }

    private function ensureSupported(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->withErrors(['email' => $message]);
    }
}
