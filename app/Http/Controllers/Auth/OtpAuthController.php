<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OtpAuthController extends Controller
{
    public function showRequestForm(): View
    {
        return view('auth.otp-request');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $code = (string) random_int(100000, 999999);

        OtpCode::where('email', $email)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        OtpCode::create([
            'email' => $email,
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
        ]);

        Mail::raw(
            "Your login OTP code is: {$code}\n\nThis code expires in 5 minutes.",
            function ($message) use ($email) {
                $message->to($email)->subject('Your Login OTP Code');
            }
        );

        return redirect()
            ->route('otp.verify.form', ['email' => $email])
            ->with('status', 'A 6-digit OTP code has been sent to your email.');
    }

    public function showVerifyForm(Request $request): View
    {
        return view('auth.otp-verify', [
            'email' => $request->query('email', old('email', '')),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);

        $email = strtolower($validated['email']);

        $otp = OtpCode::where('email', $email)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $otp || ! Hash::check($validated['code'], $otp->code)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => 'Invalid or expired OTP code.']);
        }

        $otp->update(['used_at' => now()]);

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => str($email)->before('@')->title()->toString()]
        );

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $user->ensureCustomerRoleAndProfile();
        $user->recordLogin();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute(), absolute: false));
    }
}
