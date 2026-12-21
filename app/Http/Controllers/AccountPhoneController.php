<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ContactNormalizer;
use App\Services\OtpChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class AccountPhoneController extends Controller
{
    public function sendOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        try {
            $phone = $normalizer->normalizePhone($validated['phone']);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($request, ['phone' => $e->getMessage()]);
        }

        $user = $request->user();

        if (User::where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            return $this->errorResponse($request, ['phone' => 'Unable to use this phone number for verification.']);
        }

        try {
            $otpService->issue(
                OtpChallengeService::CHANNEL_SMS,
                OtpChallengeService::PURPOSE_ACCOUNT_PHONE_CHANGE,
                $phone,
                $user->id,
                null,
                $request->ip(),
                false
            );
        } catch (Throwable $e) {
            return $this->errorResponse($request, ['phone' => $e->getMessage()], 503);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'A 6-digit verification code has been sent to your phone.',
                'phone' => $phone,
            ]);
        }

        return back()->with('status', 'phone-otp-sent');
    }

    public function verifyOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
        ]);

        try {
            $phone = $normalizer->normalizePhone($validated['phone']);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($request, ['phone' => $e->getMessage()]);
        }

        $user = $request->user();

        if (User::where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            return $this->errorResponse($request, ['phone' => 'Unable to use this phone number for verification.']);
        }

        $verified = $otpService->verify(
            OtpChallengeService::CHANNEL_SMS,
            OtpChallengeService::PURPOSE_ACCOUNT_PHONE_CHANGE,
            $phone,
            $validated['code'],
            $user->id,
            null,
            $request->ip()
        );

        if (! $verified) {
            return $this->errorResponse($request, ['code' => 'Invalid or expired phone verification code.']);
        }

        $user->forceFill([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Phone number verified.',
                'phone' => $user->phone,
                'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
            ]);
        }

        return back()->with('status', 'phone-verified');
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function errorResponse(Request $request, array $errors, int $status = 422): JsonResponse|RedirectResponse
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
