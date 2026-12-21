<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\VerifiedOrderPhone;
use App\Services\ContactNormalizer;
use App\Services\OtpChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class OrderPhoneVerificationController extends Controller
{
    public function sendOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): JsonResponse {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        try {
            $phone = $normalizer->normalizePhone($validated['phone']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['phone' => [$e->getMessage()]],
            ], 422);
        }

        try {
            $otpService->issue(
                OtpChallengeService::CHANNEL_SMS,
                OtpChallengeService::PURPOSE_ORDER_RECIPIENT_PHONE,
                $phone,
                $request->user()->id,
                null,
                $request->ip(),
                false
            );
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json([
            'message' => 'A 6-digit SMS verification code has been sent to the recipient phone.',
            'phone' => $phone,
        ]);
    }

    public function verifyOtp(
        Request $request,
        ContactNormalizer $normalizer,
        OtpChallengeService $otpService
    ): JsonResponse {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
            'customer_address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
        ]);

        try {
            $phone = $normalizer->normalizePhone($validated['phone']);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['phone' => [$e->getMessage()]],
            ], 422);
        }

        $user = $request->user();

        $verified = $otpService->verify(
            OtpChallengeService::CHANNEL_SMS,
            OtpChallengeService::PURPOSE_ORDER_RECIPIENT_PHONE,
            $phone,
            $validated['code'],
            $user->id,
            null,
            $request->ip()
        );

        if (! $verified) {
            return response()->json([
                'message' => 'Invalid or expired recipient phone verification code.',
                'errors' => ['code' => ['Invalid or expired recipient phone verification code.']],
            ], 422);
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes((int) config('otp.order_phone_verification_ttl_minutes', 30));

        VerifiedOrderPhone::updateOrCreate(
            ['user_id' => $user->id, 'phone' => $phone],
            ['verified_at' => $now, 'expires_at' => $expiresAt]
        );

        if (! empty($validated['customer_address_id'])) {
            $address = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->find($validated['customer_address_id']);

            if ($address) {
                try {
                    if ($normalizer->normalizePhone($address->contact_phone) === $phone) {
                        $address->forceFill(['phone_verified_at' => $now])->save();
                    }
                } catch (InvalidArgumentException) {
                    // Leave address unverified if stored number cannot be normalized.
                }
            }
        }

        return response()->json([
            'message' => 'Delivery contact phone verified.',
            'phone' => $phone,
            'verified_until' => $expiresAt->toIso8601String(),
        ]);
    }
}
