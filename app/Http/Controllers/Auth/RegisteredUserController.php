<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\ContactNormalizer;
use App\Services\OtpChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming customer registration request.
     * Creates a pending registration and sends a 6-digit email OTP before account creation/login.
     *
     * @throws ValidationException
     */
    public function store(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = $normalizer->normalizeEmail($validated['email']);

        // Remove prior incomplete attempts for this email without touching existing User accounts.
        PendingRegistration::query()
            ->where('email', $email)
            ->whereNull('completed_at')
            ->delete();

        $pending = PendingRegistration::create([
            'token' => Str::random(48),
            'role_slug' => 'customer',
            'name' => $validated['name'],
            'email' => $email,
            'password_hash' => Hash::make($validated['password']),
            'expires_at' => now()->addMinutes((int) config('otp.pending_registration_ttl_minutes', 60)),
        ]);

        try {
            $otpService->issue(
                OtpChallengeService::CHANNEL_EMAIL,
                OtpChallengeService::PURPOSE_REGISTRATION_EMAIL,
                $email,
                null,
                $pending->id,
                $request->ip(),
                false
            );
        } catch (Throwable $e) {
            $pending->delete();

            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 503);
            }

            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => $e->getMessage()]);
        }

        $verifyUrl = route('register.verify.show', ['token' => $pending->token]);

        if ($request->expectsJson()) {
            return response()->json([
                'token' => $pending->token,
                'verify_url' => $verifyUrl,
                'requires_email_verification' => true,
                'requires_phone_verification' => false,
            ], 201);
        }

        return redirect($verifyUrl)
            ->with('status', 'We sent a 6-digit verification code to your email. Verify it to finish creating your account.');
    }
}
