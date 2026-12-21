<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_MINUTES = 15;

    /**
     * The resolved rate limiting throttle key.
     */
    protected ?string $throttleKey = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $user = $this->verifyCredentials();

        Auth::login($user, $this->boolean('remember'));
    }

    /**
     * Verify email/password credentials, enforce account status and lockout rules,
     * and return the authenticated user without starting a session yet.
     *
     * @throws ValidationException
     */
    public function verifyCredentials(): User
    {
        $this->ensureIsNotRateLimited();

        $user = $this->resolveUser();

        if ($user && in_array($user->status, ['suspended', 'deactivated'], true)) {
            throw ValidationException::withMessages([
                'email' => 'Your account is currently '.$user->status.'. Please contact support.',
            ]);
        }

        if ($user?->isLocked()) {
            $seconds = max(1, (int) now()->diffInSeconds($user->locked_until, false));

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
            ]);
        }

        if (! Auth::validate($this->only('email', 'password')) || ! $user) {
            RateLimiter::hit($this->throttleKey());

            if ($user) {
                $user->recordFailedLogin(self::MAX_ATTEMPTS, self::LOCK_MINUTES);

                Log::warning('Failed login attempt', [
                    'user_id' => $user->id,
                    'ip' => $this->ip(),
                    'failed_login_attempts' => $user->failed_login_attempts,
                    'locked' => $user->isLocked(),
                ]);

                if ($user->isLocked()) {
                    event(new Lockout($this));
                }
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        $user->clearFailedLogins();

        return $user;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        if ($this->throttleKey !== null) {
            return $this->throttleKey;
        }

        $user = $this->resolveUser();

        return $this->throttleKey = $user
            ? 'user:'.$user->getAuthIdentifier().'|'.$this->ip()
            : Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    protected function resolveUser(): ?User
    {
        $email = $this->input('email');

        if (! is_string($email) || $email === '') {
            return null;
        }

        return User::where('email', Str::lower($email))->first();
    }
}
