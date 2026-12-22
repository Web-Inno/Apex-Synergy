<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use MMPay\MMPay;
use RuntimeException;
use Throwable;

class MmpayService
{
    public function isConfigured(): bool
    {
        return filled(config('services.mmpay.app_id'))
            && filled(config('services.mmpay.publishable_key'))
            && filled(config('services.mmpay.secret_key'));
    }

    public function makeSdk(): MMPay
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('MyanMyanPay credentials are not configured.');
        }

        return new MMPay([
            'appId' => (string) config('services.mmpay.app_id'),
            'publishableKey' => (string) config('services.mmpay.publishable_key'),
            'secretKey' => (string) config('services.mmpay.secret_key'),
            'apiBaseUrl' => rtrim((string) config('services.mmpay.api_base_url', 'https://ezapi.myanmyanpay.com'), '/'),
        ]);
    }

    public function resolveCallbackUrl(): ?string
    {
        $configured = trim((string) config('services.mmpay.callback_url', ''));
        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL) !== false) {
            return $configured;
        }

        $routeUrl = route('mmpay.webhook');
        $parts = parse_url($routeUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme === 'https' && ! in_array($host, ['localhost', '127.0.0.1', '::1', ''], true)) {
            return $routeUrl;
        }

        return null;
    }

    public function signPayload(string $rawBody, string $nonce): string
    {
        $secret = (string) config('services.mmpay.secret_key', '');
        if ($secret === '') {
            throw new RuntimeException('MMPAY_SECRET_KEY is not configured.');
        }

        return hash_hmac('sha256', $nonce.'.'.$rawBody, $secret);
    }

    public function verifyWebhookSignature(string $rawBody, string $nonce, string $signature): bool
    {
        $secret = (string) config('services.mmpay.secret_key', '');
        if ($secret === '' || $rawBody === '' || $nonce === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $nonce.'.'.$rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Create a payment intent via the official MyanMyanPay PHP SDK.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function createOrder(
        string $orderId,
        int $amountMmk,
        array $items,
        ?string $callbackUrl = null,
        ?string $customMessage = null
    ): array {
        $payload = [
            'orderId' => $orderId,
            'amount' => $amountMmk,
            'currency' => 'MMK',
            'items' => $items,
        ];

        $resolvedCallback = $callbackUrl ?: $this->resolveCallbackUrl();
        if (filled($resolvedCallback)) {
            $payload['callbackUrl'] = $resolvedCallback;
        }

        if (filled($customMessage)) {
            $payload['customMessage'] = $customMessage;
        }

        try {
            $response = $this->makeSdk()->pay($payload);
        } catch (Throwable $e) {
            Log::error('MyanMyanPay payment creation failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'MMQR payment service is temporarily unavailable. Please try again or choose another payment method.',
                previous: $e
            );
        }

        if (! is_array($response) || empty($response['qr'])) {
            Log::warning('MyanMyanPay payment response missing QR string', [
                'order_id' => $orderId,
            ]);

            throw new RuntimeException(
                'MMQR payment service did not return a valid QR code. Please try again.'
            );
        }

        return $response;
    }

    /**
     * Fetch the real-time status and QR of an existing transaction via the official SDK.
     *
     * @return array<string, mixed>
     */
    public function getTransaction(string $orderId): array
    {
        try {
            $response = $this->makeSdk()->get(['orderId' => $orderId]);
        } catch (Throwable $e) {
            Log::warning('MyanMyanPay transaction lookup failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Unable to check MMQR payment status right now.',
                previous: $e
            );
        }

        return is_array($response) ? $response : [];
    }
}
