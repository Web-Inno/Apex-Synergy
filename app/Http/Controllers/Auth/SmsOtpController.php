<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SmsOtpCode;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsOtpController extends Controller
{
    /**
     * OTP lifetime in minutes.
     */
    private const EXPIRES_IN_MINUTES = 5;

    /**
     * Seconds a client must wait before requesting another code for the same phone.
     */
    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Maximum incorrect verification attempts per code.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Roles accepted from the frontend registration flow.
     *
     * @var list<string>
     */
    private const ROLES = ['customer', 'restaurant', 'delivery_biker'];

    /**
     * Send (or resend) a 4-digit SMS verification code.
     */
    public function send(Request $request, SmsService $sms): JsonResponse
    {
        $validated = $request->validate([
            'countryCode' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:30'],
            'role' => ['nullable', 'string', 'in:'.implode(',', self::ROLES)],
        ]);

        $digits = preg_replace('/\D+/', '', $validated['phoneNumber']);

        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return response()->json([
                'ok' => false,
                'message' => 'Please enter a valid phone number (7 to 15 digits).',
            ], 422);
        }

        $phone = $validated['countryCode'].$digits;
        $role = $validated['role'] ?? null;

        $latest = SmsOtpCode::where('phone', $phone)->latest('id')->first();

        if ($latest) {
            $availableAt = $latest->created_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

            if ($availableAt->isFuture()) {
                $wait = (int) ceil(now()->floatDiffInSeconds($availableAt));

                return response()->json([
                    'ok' => false,
                    'message' => "Please wait {$wait} seconds before requesting another code.",
                    'cooldownSeconds' => $wait,
                ]);
            }
        }

        // Any still-active code for this phone is superseded by the new one.
        SmsOtpCode::where('phone', $phone)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $otp = SmsOtpCode::create([
            'phone' => $phone,
            'role' => $role,
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ]);

        try {
            $sms->send(
                $phone,
                "Your HuHu verification code is {$code}. It expires in ".self::EXPIRES_IN_MINUTES.' minutes.'
            );
        } catch (Throwable $e) {
            $otp->forceFill(['used_at' => now()])->save();

            Log::error('Failed to send SMS OTP', [
                'phone' => $phone,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('Unable to send the verification code right now. Please try again.');
        }

        return response()->json([
            'ok' => true,
            'message' => 'A verification code has been sent to your phone.',
            'cooldownSeconds' => self::RESEND_COOLDOWN_SECONDS,
        ]);
    }

    /**
     * Verify the code entered by the user.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'countryCode' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'phoneNumber' => ['required', 'string', 'max:30'],
            'code' => ['required', 'string', 'digits:4'],
            'role' => ['nullable', 'string', 'in:'.implode(',', self::ROLES)],
        ]);

        $digits = preg_replace('/\D+/', '', $validated['phoneNumber']);
        $phone = $validated['countryCode'].$digits;

        $otp = SmsOtpCode::where('phone', $phone)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            return $this->failure('No active verification code found. Please request a new code.');
        }

        if ($otp->expires_at->isPast()) {
            $otp->forceFill(['used_at' => now()])->save();

            return response()->json([
                'ok' => false,
                'expired' => true,
                'message' => 'This verification code has expired. Please request a new code.',
            ]);
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->forceFill(['used_at' => now()])->save();

            return $this->failure('Too many incorrect attempts. Please request a new code.');
        }

        if (! Hash::check($validated['code'], $otp->code)) {
            $otp->increment('attempts');

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->forceFill(['used_at' => now()])->save();

                return $this->failure('Too many incorrect attempts. Please request a new code.');
            }

            return $this->failure('Incorrect verification code. Please check and try again.');
        }

        $otp->forceFill([
            'used_at' => now(),
            'verified_at' => now(),
        ])->save();

        $request->session()->put('sms_otp_verified', [
            'phone' => $phone,
            'role' => $validated['role'] ?? $otp->role,
            'verified_at' => now()->toIso8601String(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Phone number verified!',
        ]);
    }

    private function failure(string $message): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => $message,
        ]);
    }
}
