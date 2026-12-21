<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DeliveryPartnerRegisterRequest;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\ContactNormalizer;
use App\Services\OtpChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class DeliveryPartnerRegisterController extends Controller
{
    public function create(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'role' => 'delivery_partner',
                'submit_url' => route('register.delivery-partner.store'),
                'vehicle_types' => ['bicycle', 'motorcycle', 'car', 'van'],
                'fields' => [
                    'name',
                    'email',
                    'phone',
                    'password',
                    'password_confirmation',
                    'vehicle_type',
                    'vehicle_number',
                    'nrc_number',
                    'nrc_front_image',
                    'nrc_back_image',
                    'identity_document',
                    'license_document',
                ],
            ]);
        }

        return view('auth.register-delivery-partner');
    }

    public function store(
        DeliveryPartnerRegisterRequest $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $email = $normalizer->normalizeEmail($validated['email']);

        try {
            $phone = $normalizer->normalizePhone($validated['phone']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['phone' => $e->getMessage()]);
        }

        if (User::where('phone', $phone)->exists()) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['phone' => 'The phone number has already been taken.']);
        }

        $nrcFrontPath = $request->file('nrc_front_image')?->store('documents/delivery-partners/nrc', 'local');
        $nrcBackPath = $request->file('nrc_back_image')?->store('documents/delivery-partners/nrc', 'local');
        $identityDocumentPath = $request->file('identity_document')?->store('documents/delivery-partners/identity', 'local');
        $licenseDocumentPath = $request->file('license_document')?->store('documents/delivery-partners/license', 'local');

        PendingRegistration::query()
            ->where('email', $email)
            ->whereNull('completed_at')
            ->delete();

        $pending = PendingRegistration::create([
            'token' => Str::random(48),
            'role_slug' => 'delivery_partner',
            'name' => $validated['name'],
            'email' => $email,
            'phone' => $phone,
            'password_hash' => Hash::make($validated['password']),
            'payload' => [
                'vehicle_type' => $validated['vehicle_type'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'nrc_number' => $validated['nrc_number'],
                'nrc_front_image' => $nrcFrontPath,
                'nrc_back_image' => $nrcBackPath,
                'identity_document' => $identityDocumentPath,
                'license_document' => $licenseDocumentPath,
            ],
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

            $otpService->issue(
                OtpChallengeService::CHANNEL_SMS,
                OtpChallengeService::PURPOSE_REGISTRATION_PHONE,
                $phone,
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
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => $e->getMessage()]);
        }

        $verifyUrl = route('register.verify.show', ['token' => $pending->token]);

        if ($request->expectsJson()) {
            return response()->json([
                'token' => $pending->token,
                'verify_url' => $verifyUrl,
                'requires_email_verification' => true,
                'requires_phone_verification' => true,
            ], 201);
        }

        return redirect($verifyUrl)
            ->with('status', 'We sent 6-digit verification codes to your email and phone. Verify both to complete delivery partner registration.');
    }
}
