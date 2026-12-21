<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TextBeeSmsSender implements SmsSender
{
    public function send(string $toE164, string $message): void
    {
        $apiKey = config('otp.sms.textbee.api_key');
        $deviceId = config('otp.sms.textbee.device_id');
        $baseUrl = rtrim((string) config('otp.sms.textbee.base_url', 'https://api.textbee.dev/api/v1'), '/');
        $timeout = (int) config('otp.sms.timeout_seconds', 10);

        if (blank($apiKey)) {
            throw new SmsDeliveryException('TextBee API key is not configured.');
        }

        $payload = [
            'recipients' => [$toE164],
            'message' => $message,
        ];

        // Required for your specific gateway phone if you have multiple devices
        if (filled($deviceId)) {
            $payload['deviceId'] = $deviceId;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'Accept' => 'application/json',
                'Idempotency-Key' => (string) Str::uuid(),
            ])
                ->timeout($timeout)
                ->post("{$baseUrl}/gateway/send-sms", $payload);
        } catch (ConnectionException $e) {
            Log::error('TextBee connection failed', [
                'to' => $toE164,
                'error' => $e->getMessage(),
            ]);

            throw new SmsDeliveryException('Could not reach TextBee API.', previous: $e);
        }

        if (! $response->successful()) {
            $providerMessage = $response->json('message') ?? $response->json('error');

            Log::warning('TextBee SMS rejected', [
                'to' => $toE164,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            throw new SmsDeliveryException(
                $providerMessage
                    ? 'TextBee rejected the SMS request: '.$providerMessage
                    : 'TextBee rejected the SMS request (HTTP '.$response->status().').'
            );
        }
    }
}
