<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebhookSmsSender implements SmsSender
{
    public function send(string $toE164, string $message): void
    {
        $url = config('otp.sms.webhook_url');
        if (! is_string($url) || trim($url) === '') {
            throw new SmsDeliveryException('SMS webhook URL is not configured.');
        }

        $token = config('otp.sms.webhook_token');
        $senderId = config('otp.sms.sender_id', 'ApexSynergy');
        $timeout = (int) config('otp.sms.timeout_seconds', 10);

        try {
            $request = Http::timeout($timeout)->acceptJson();

            if (is_string($token) && $token !== '') {
                $request = $request->withToken($token);
            }

            $response = $request->post($url, [
                'to' => $toE164,
                'message' => $message,
                'sender_id' => $senderId,
            ]);

            if (! $response->successful()) {
                throw new SmsDeliveryException('SMS provider rejected the delivery request.');
            }
        } catch (SmsDeliveryException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new SmsDeliveryException('Unable to reach the configured SMS provider.', 0, $e);
        }
    }
}
