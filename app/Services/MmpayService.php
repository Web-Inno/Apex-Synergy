<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MmpayService
{
    public function isConfigured(): bool
    {
        return filled(config('services.mmpay.app_id'))
            && filled(config('services.mmpay.publishable_key'))
            && filled(config('services.mmpay.secret_key'));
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
        if ($secret === '' || $nonce === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $nonce.'.'.$rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Perform sandbox handshake and return the short-lived bearer/btoken.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function sandboxHandshake(string $orderId, int $amountMmk, array $items): string
    {
        $baseUrl = rtrim((string) config('services.mmpay.api_base_url'), '/');
        $payload = [
            'appId' => config('services.mmpay.app_id'),
            'orderId' => $orderId,
            'amount' => $amountMmk,
            'currency' => 'MMK',
            'items' => $items,
        ];

        $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $nonce = Str::uuid()->toString();
        $signature = $this->signPayload($rawBody, $nonce);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Mmpay-Nonce' => $nonce,
            'X-Mmpay-Signature' => $signature,
        ])->timeout(15)->withBody($rawBody, 'application/json')->post("{$baseUrl}/payments/sandbox-handshake");

        if (! $response->successful()) {
            throw new RuntimeException('MyanMyanPay sandbox handshake failed (HTTP '.$response->status().').');
        }

        $btoken = $response->json('btoken') ?? $response->json('data.btoken');
        if (! is_string($btoken) || $btoken === '') {
            throw new RuntimeException('MyanMyanPay sandbox handshake did not return a valid btoken.');
        }

        return $btoken;
    }

    /**
     * Create a payment order on MyanMyanPay (with sandbox handshake in sandbox mode).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function createOrder(string $orderId, int $amountMmk, array $items, ?string $callbackUrl = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('MyanMyanPay credentials are not configured.');
        }

        $baseUrl = rtrim((string) config('services.mmpay.api_base_url'), '/');
        $mode = (string) config('services.mmpay.mode', 'sandbox');

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        if ($mode === 'sandbox') {
            $headers['X-Mmpay-Btoken'] = $this->sandboxHandshake($orderId, $amountMmk, $items);
        } else {
            $nonce = Str::uuid()->toString();
            $headers['X-Mmpay-Nonce'] = $nonce;
        }

        $payload = array_filter([
            'appId' => config('services.mmpay.app_id'),
            'orderId' => $orderId,
            'amount' => $amountMmk,
            'currency' => 'MMK',
            'items' => $items,
            'callbackUrl' => $callbackUrl,
        ], fn ($value) => $value !== null);

        $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (isset($headers['X-Mmpay-Nonce'])) {
            $headers['X-Mmpay-Signature'] = $this->signPayload($rawBody, $headers['X-Mmpay-Nonce']);
        }

        $response = Http::withHeaders($headers)
            ->timeout(15)
            ->withBody($rawBody, 'application/json')
            ->post("{$baseUrl}/payments/create");

        if (! $response->successful()) {
            throw new RuntimeException('MyanMyanPay payment creation failed (HTTP '.$response->status().').');
        }

        return $response->json() ?? [];
    }
}
