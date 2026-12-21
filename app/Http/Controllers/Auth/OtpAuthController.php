<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ContactNormalizer;
use App\Services\OtpChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class OtpAuthController extends Controller
{
    public function showRequestForm(): View
    {
        return view('auth.otp-request');
    }

    public function sendOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $normalizer->normalizeEmail($validated['email']);
        $user = User::where('email', $email)->first();

        // Only send an OTP for existing, eligible accounts without revealing account existence.
        if (
            $user !== null
            && ! in_array($user->status, ['suspended', 'deactivated'], true)
            && ! $user->isLocked()
        ) {
            try {
                $otpService->issue(
                    OtpChallengeService::CHANNEL_EMAIL,
                    OtpChallengeService::PURPOSE_LOGIN_EMAIL,
                    $email,
                    $user->id,
                    null,
                    $request->ip(),
                    false
                );
            } catch (Throwable $e) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => $e->getMessage()]);
            }
        }

        return redirect()
            ->route('otp.verify.form', ['email' => $email])
            ->with('status', 'If an eligible account exists for this email, a 6-digit OTP code has been sent.');
    }

    public function showVerifyForm(Request $request): View
    {
        return view('auth.otp-verify', [
            'email' => $request->query('email', old('email', '')),
        ]);
    }

    public function verifyOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);

        $email = $normalizer->normalizeEmail($validated['email']);
        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => 'Invalid or expired OTP code.']);
        }

        if (in_array($user->status, ['suspended', 'deactivated'], true)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account is currently '.$user->status.'. Please contact support.']);
        }

        if ($user->isLocked()) {
            $seconds = max(1, (int) now()->diffInSeconds($user->locked_until, false));

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ])]);
        }

        $verified = $otpService->verify(
            OtpChallengeService::CHANNEL_EMAIL,
            OtpChallengeService::PURPOSE_LOGIN_EMAIL,
            $email,
            $validated['code'],
            $user->id,
            null,
            $request->ip()
        );

        if (! $verified) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => 'Invalid or expired OTP code.']);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->clearFailedLogins();
        $user->recordLogin();

        $pendingLogin = $request->session()->pull('login_otp_pending');
        $remember = is_array($pendingLogin) && ($pendingLogin['user_id'] ?? null) === $user->id
            ? (bool) ($pendingLogin['remember'] ?? false)
            : true;

        Auth::login($user, remember: $remember);
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute(), absolute: false));
    }
}
