<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RestaurantRegisterRequest;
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

class RestaurantRegisterController extends Controller
{
    public function create(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'role' => 'restaurant',
                'submit_url' => route('register.restaurant.store'),
                'fields' => [
                    'name',
                    'email',
                    'phone',
                    'password',
                    'password_confirmation',
                    'restaurant_name',
                    'restaurant_phone',
                    'restaurant_email',
                    'description',
                    'nrc_number',
                    'nrc_front_image',
                    'nrc_back_image',
                    'business_document',
                ],
            ]);
        }

        return view('auth.register-restaurant');
    }

    public function store(
        RestaurantRegisterRequest $request,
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

        $nrcFrontPath = $request->file('nrc_front_image')?->store('documents/restaurants/nrc', 'local');
        $nrcBackPath = $request->file('nrc_back_image')?->store('documents/restaurants/nrc', 'local');
        $businessDocumentPath = $request->file('business_document')?->store('documents/restaurants/business', 'local');

        PendingRegistration::query()
            ->where('email', $email)
            ->whereNull('completed_at')
            ->delete();

        $pending = PendingRegistration::create([
            'token' => Str::random(48),
            'role_slug' => 'restaurant',
            'name' => $validated['name'],
            'email' => $email,
            'phone' => $phone,
            'password_hash' => Hash::make($validated['password']),
            'payload' => [
                'restaurant_name' => $validated['restaurant_name'],
                'restaurant_phone' => $validated['restaurant_phone'],
                'restaurant_email' => $validated['restaurant_email'] ?? $email,
                'description' => $validated['description'] ?? null,
                'nrc_number' => $validated['nrc_number'],
                'nrc_front_image' => $nrcFrontPath,
                'nrc_back_image' => $nrcBackPath,
                'business_document' => $businessDocumentPath,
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
            ->with('status', 'We sent 6-digit verification codes to your email and phone. Verify both to complete restaurant registration.');
    }
}
