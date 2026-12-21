<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpChallengeService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class RegistrationVerificationController extends Controller
{
    public function show(Request $request, string $token): View|JsonResponse
    {
        $pending = $this->findActivePending($token);

        if ($request->expectsJson()) {
            return response()->json([
                'token' => $pending->token,
                'role' => $pending->role_slug,
                'email' => $pending->email,
                'email_verified' => $pending->email_verified_at !== null,
                'requires_phone_verification' => $pending->requiresPhoneVerification(),
                'phone_verified' => $pending->phone_verified_at !== null,
            ]);
        }

        return view('auth.register-verify', [
            'pending' => $pending,
        ]);
    }

    public function verifyEmail(Request $request, string $token, OtpChallengeService $otpService): RedirectResponse|JsonResponse
    {
        $pending = $this->findActivePending($token);

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if ($pending->email_verified_at === null) {
            $verified = $otpService->verify(
                OtpChallengeService::CHANNEL_EMAIL,
                OtpChallengeService::PURPOSE_REGISTRATION_EMAIL,
                $pending->email,
                $validated['code'],
                null,
                $pending->id,
                $request->ip()
            );

            if (! $verified) {
                return $this->errorResponse($request, ['code' => 'Invalid or expired email verification code.']);
            }

            $pending->forceFill(['email_verified_at' => now()])->save();
        }

        return $this->completeOrContinue($request, $pending->refresh());
    }

    public function verifyPhone(Request $request, string $token, OtpChallengeService $otpService): RedirectResponse|JsonResponse
    {
        $pending = $this->findActivePending($token);

        if (! $pending->requiresPhoneVerification() || ! $pending->phone) {
            return $this->errorResponse($request, ['phone_code' => 'Phone verification is not required for this registration.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if ($pending->phone_verified_at === null) {
            $verified = $otpService->verify(
                OtpChallengeService::CHANNEL_SMS,
                OtpChallengeService::PURPOSE_REGISTRATION_PHONE,
                $pending->phone,
                $validated['code'],
                null,
                $pending->id,
                $request->ip()
            );

            if (! $verified) {
                return $this->errorResponse($request, ['phone_code' => 'Invalid or expired SMS verification code.']);
            }

            $pending->forceFill(['phone_verified_at' => now()])->save();
        }

        return $this->completeOrContinue($request, $pending->refresh());
    }

    public function resend(Request $request, string $token, OtpChallengeService $otpService): RedirectResponse|JsonResponse
    {
        $pending = $this->findActivePending($token);

        $validated = $request->validate([
            'channel' => ['required', 'string', Rule::in(['email', 'sms'])],
        ]);

        try {
            if ($validated['channel'] === 'sms') {
                if (! $pending->requiresPhoneVerification() || ! $pending->phone) {
                    return $this->errorResponse($request, ['channel' => 'SMS verification is not applicable for this registration.']);
                }

                $otpService->issue(
                    OtpChallengeService::CHANNEL_SMS,
                    OtpChallengeService::PURPOSE_REGISTRATION_PHONE,
                    $pending->phone,
                    null,
                    $pending->id,
                    $request->ip(),
                    true
                );
            } else {
                $otpService->issue(
                    OtpChallengeService::CHANNEL_EMAIL,
                    OtpChallengeService::PURPOSE_REGISTRATION_EMAIL,
                    $pending->email,
                    null,
                    $pending->id,
                    $request->ip(),
                    true
                );
            }
        } catch (Throwable $e) {
            return $this->errorResponse($request, ['resend' => $e->getMessage()], 503);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'A new verification code has been sent.']);
        }

        return back()->with('status', 'A new verification code has been sent.');
    }

    private function completeOrContinue(Request $request, PendingRegistration $pending): RedirectResponse|JsonResponse
    {
        if (! $pending->isReadyToComplete()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'completed' => false,
                    'email_verified' => $pending->email_verified_at !== null,
                    'phone_verified' => $pending->phone_verified_at !== null,
                ]);
            }

            return redirect()
                ->route('register.verify.show', ['token' => $pending->token])
                ->with('status', 'Verification step saved. Complete remaining verification to finish.');
        }

        $user = DB::transaction(function () use ($pending) {
            $locked = PendingRegistration::query()
                ->whereKey($pending->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->completed_at !== null) {
                return User::where('email', $locked->email)->firstOrFail();
            }

            abort_if(User::where('email', $locked->email)->exists(), 422, 'An account with this email already exists.');

            if ($locked->phone !== null) {
                abort_if(User::where('phone', $locked->phone)->exists(), 422, 'An account with this phone number already exists.');
            }

            $role = Role::where('slug', $locked->role_slug)->firstOrFail();

            $user = User::create([
                'role_id' => $role->id,
                'name' => $locked->name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'password' => $locked->password_hash,
                'status' => 'active',
            ]);

            $user->forceFill([
                'email_verified_at' => $locked->email_verified_at,
                'phone_verified_at' => $locked->phone_verified_at,
            ])->save();

            $payload = $locked->payload ?? [];

            if ($locked->role_slug === 'customer') {
                $user->ensureCustomerRoleAndProfile();
            } elseif ($locked->role_slug === 'restaurant') {
                $baseSlug = Str::slug((string) ($payload['restaurant_name'] ?? $locked->name));
                $user->restaurantProfile()->create([
                    'name' => $payload['restaurant_name'],
                    'slug' => $baseSlug.'-'.Str::lower(Str::random(6)),
                    'phone' => $payload['restaurant_phone'],
                    'email' => $payload['restaurant_email'] ?? $locked->email,
                    'description' => $payload['description'] ?? null,
                    'nrc_number' => $payload['nrc_number'],
                    'nrc_front_image' => $payload['nrc_front_image'] ?? null,
                    'nrc_back_image' => $payload['nrc_back_image'] ?? null,
                    'business_document' => $payload['business_document'] ?? null,
                    'approval_status' => 'pending',
                ]);
            } elseif ($locked->role_slug === 'delivery_partner') {
                $user->deliveryPartnerProfile()->create([
                    'vehicle_type' => $payload['vehicle_type'],
                    'vehicle_number' => $payload['vehicle_number'] ?? null,
                    'nrc_number' => $payload['nrc_number'],
                    'nrc_front_image' => $payload['nrc_front_image'] ?? null,
                    'nrc_back_image' => $payload['nrc_back_image'] ?? null,
                    'identity_document' => $payload['identity_document'] ?? null,
                    'license_document' => $payload['license_document'] ?? null,
                    'verification_status' => 'pending',
                    'availability_status' => 'offline',
                ]);
            }

            $user->recordLogin();
            $locked->forceFill(['completed_at' => now()])->save();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $redirectTo = route($user->dashboardRoute(), absolute: false);

        if ($request->expectsJson()) {
            return response()->json([
                'completed' => true,
                'redirect' => $redirectTo,
            ]);
        }

        return redirect($redirectTo);
    }

    private function findActivePending(string $token): PendingRegistration
    {
        return PendingRegistration::query()
            ->where('token', $token)
            ->whereNull('completed_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function errorResponse(Request $request, array $errors, int $status = 422): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => reset($errors),
                'errors' => $errors,
            ], $status);
        }

        return back()->withErrors($errors);
    }
}
