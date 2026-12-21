<?php

namespace App\Services;

use InvalidArgumentException;

class ContactNormalizer
{
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Normalize a phone number to E.164 format (defaulting local Myanmar numbers to +95).
     *
     * @throws InvalidArgumentException
     */
    public function normalizePhone(string $phone, ?string $defaultCountryCode = null): string
    {
        $defaultCountryCode ??= (string) config('otp.default_country_code', '+95');
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($phone)) ?? '';

        if ($cleaned === '') {
            throw new InvalidArgumentException('Phone number cannot be empty.');
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+'.substr($cleaned, 2);
        } elseif (! str_starts_with($cleaned, '+')) {
            $ccDigits = ltrim($defaultCountryCode, '+');
            if (str_starts_with($cleaned, '0')) {
                $cleaned = '+'.$ccDigits.substr($cleaned, 1);
            } elseif (str_starts_with($cleaned, $ccDigits)) {
                $cleaned = '+'.$cleaned;
            } else {
                $cleaned = '+'.$ccDigits.$cleaned;
            }
        }

        if (! preg_match('/^\+[1-9]\d{6,14}$/', $cleaned)) {
            throw new InvalidArgumentException('Please provide a valid phone number.');
        }

        return $cleaned;
    }
}
