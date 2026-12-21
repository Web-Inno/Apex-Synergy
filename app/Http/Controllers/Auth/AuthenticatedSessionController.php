<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\OtpChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request by verifying credentials
     * and sending a 6-digit email OTP before completing login.
     */
    public function store(LoginRequest $request, OtpChallengeService $otpService): RedirectResponse
    {
        $user = $request->verifyCredentials();

        try {
            $otpService->issue(
                OtpChallengeService::CHANNEL_EMAIL,
                OtpChallengeService::PURPOSE_LOGIN_EMAIL,
                $user->email,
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

        $request->session()->put('login_otp_pending', [
            'user_id' => $user->id,
            'remember' => $request->boolean('remember'),
        ]);

        return redirect()
            ->route('otp.verify.form', ['email' => $user->email])
            ->with('status', 'We sent a 6-digit verification code to your email. Enter it to finish signing in.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
