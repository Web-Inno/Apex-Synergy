<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Models\OtpCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OtpChallengeService
{
    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_SMS = 'sms';

    public const PURPOSE_REGISTRATION_EMAIL = 'registration-email';

    public const PURPOSE_REGISTRATION_PHONE = 'registration-phone';

    public const PURPOSE_ACCOUNT_PHONE_CHANGE = 'account-phone-change';

    public const PURPOSE_ORDER_RECIPIENT_PHONE = 'order-recipient-phone';

    public const PURPOSE_LOGIN_EMAIL = 'login-email';

    public function __construct(
        private readonly ContactNormalizer $normalizer,
        private readonly SmsSender $smsSender
    ) {}

    /**
     * Issue and deliver a cryptographically random 6-digit OTP challenge.
     * Never logs the OTP value and fails explicitly if mail/SMS delivery fails.
     *
     * @throws RuntimeException
     */
    public function issue(
        string $channel,
        string $purpose,
        string $destination,
        ?int $userId = null,
        ?int $pendingRegistrationId = null,
        ?string $ipAddress = null,
        bool $enforceCooldown = true
    ): OtpCode {
        $normalizedDestination = $this->normalizeDestination($channel, $destination);

        if ($ipAddress !== null) {
            $ipKey = "otp-send:ip:{$purpose}:{$ipAddress}";
            if (RateLimiter::tooManyAttempts($ipKey, 15)) {
                throw new RuntimeException('Too many verification requests from this IP. Please try again later.');
            }
            RateLimiter::hit($ipKey, 300);
        }

        $destKey = "otp-send:dest:{$purpose}:".sha1($normalizedDestination);
        if (RateLimiter::tooManyAttempts($destKey, 5)) {
            throw new RuntimeException('Too many verification codes requested for this destination. Please wait.');
        }
        RateLimiter::hit($destKey, 300);

        $cooldown = (int) config('otp.resend_cooldown_seconds', 60);
        if ($enforceCooldown && $cooldown > 0) {
            $recent = OtpCode::query()
                ->where('channel', $channel)
                ->where('purpose', $purpose)
                ->where('destination', $normalizedDestination)
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->when($pendingRegistrationId !== null, fn ($q) => $q->where('pending_registration_id', $pendingRegistrationId))
                ->where('last_sent_at', '>', now()->subSeconds($cooldown))
                ->exists();

            if ($recent) {
                throw new RuntimeException("Please wait {$cooldown} seconds before requesting another verification code.");
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttl = (int) config('otp.ttl_seconds', 300);
        $maxAttempts = (int) config('otp.max_attempts', 5);
        $now = now();

        $otp = DB::transaction(function () use (
            $channel,
            $purpose,
            $normalizedDestination,
            $userId,
            $pendingRegistrationId,
            $code,
            $ttl,
            $maxAttempts,
            $now
        ) {
            OtpCode::query()
                ->where('channel', $channel)
                ->where('purpose', $purpose)
                ->where('destination', $normalizedDestination)
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->when($pendingRegistrationId !== null, fn ($q) => $q->where('pending_registration_id', $pendingRegistrationId))
                ->whereNull('used_at')
                ->update(['used_at' => $now]);

            return OtpCode::create([
                'channel' => $channel,
                'purpose' => $purpose,
                'destination' => $normalizedDestination,
                'email' => $channel === self::CHANNEL_EMAIL ? $normalizedDestination : null,
                'user_id' => $userId,
                'pending_registration_id' => $pendingRegistrationId,
                'code' => Hash::make($code),
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'expires_at' => $now->copy()->addSeconds($ttl),
                'last_sent_at' => $now,
            ]);
        });

        try {
            $this->deliver($channel, $purpose, $normalizedDestination, $code, $ttl);
        } catch (Throwable $e) {
            // Invalidate the undelivered challenge so it can never be guessed or used.
            $otp->forceFill(['used_at' => now()])->save();

            if ($e instanceof SmsDeliveryException) {
                throw $e;
            }

            throw new RuntimeException('Unable to deliver verification code. Please check your mail/SMS configuration.', 0, $e);
        }

        return $otp;
    }

    /**
     * Atomically verify and consume a 6-digit OTP challenge bound to channel, purpose, destination, and owner.
     */
    public function verify(
        string $channel,
        string $purpose,
        string $destination,
        string $code,
        ?int $userId = null,
        ?int $pendingRegistrationId = null,
        ?string $ipAddress = null
    ): bool {
        try {
            $normalizedDestination = $this->normalizeDestination($channel, $destination);
        } catch (InvalidArgumentException) {
            return false;
        }

        if ($ipAddress !== null) {
            $ipKey = "otp-verify:ip:{$purpose}:{$ipAddress}";
            if (RateLimiter::tooManyAttempts($ipKey, 20)) {
                return false;
            }
            RateLimiter::hit($ipKey, 300);
        }

        return DB::transaction(function () use (
            $channel,
            $purpose,
            $normalizedDestination,
            $code,
            $userId,
            $pendingRegistrationId
        ) {
            $otp = OtpCode::query()
                ->where('channel', $channel)
                ->where('purpose', $purpose)
                ->where('destination', $normalizedDestination)
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->when($pendingRegistrationId !== null, fn ($q) => $q->where('pending_registration_id', $pendingRegistrationId))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return false;
            }

            if ($otp->attempts >= $otp->max_attempts) {
                $otp->forceFill(['used_at' => now()])->save();

                return false;
            }

            if (! Hash::check($code, $otp->code)) {
                $attempts = $otp->attempts + 1;
                $otp->forceFill([
                    'attempts' => $attempts,
                    'used_at' => $attempts >= $otp->max_attempts ? now() : null,
                ])->save();

                return false;
            }

            $otp->forceFill(['used_at' => now()])->save();

            return true;
        });
    }

    private function normalizeDestination(string $channel, string $destination): string
    {
        return $channel === self::CHANNEL_SMS
            ? $this->normalizer->normalizePhone($destination)
            : $this->normalizer->normalizeEmail($destination);
    }

    private function deliver(string $channel, string $purpose, string $destination, string $code, int $ttlSeconds): void
    {
        $minutes = max(1, (int) ceil($ttlSeconds / 60));

        if ($channel === self::CHANNEL_SMS) {
            $this->smsSender->send(
                $destination,
                "Your Apex Synergy verification code is {$code}. It expires in {$minutes} minutes."
            );

            return;
        }

        $subject = match ($purpose) {
            self::PURPOSE_REGISTRATION_EMAIL => 'Verify Your Email Address',
            self::PURPOSE_LOGIN_EMAIL => 'Your Login OTP Code',
            default => 'Your Verification Code',
        };

        Mail::raw(
            "Your verification code is: {$code}\n\nThis code expires in {$minutes} minutes.",
            function ($message) use ($destination, $subject) {
                $message->to($destination)->subject($subject);
            }
        );
    }
}
