<?php

namespace App\Services;

use App\Services\Sms\TextBeeSmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsService
{
    /**
     * Send an SMS message using the configured driver.
     *
     * Supported drivers (config/services.php -> sms.driver):
     *   - log    : writes the message to storage/logs/laravel.log (local/dev)
     *   - twilio : sends through the Twilio Messages API
     */
    public function send(string $to, string $message): void
    {
        $driver = config('services.sms.driver', 'log');

        match ($driver) {
            'log' => Log::info('SMS dispatched', [
                'to' => $to,
                'message' => $message,
            ]),
            'twilio' => $this->sendViaTwilio($to, $message),
            'textbee' => (new TextBeeSmsSender)->send($to, $message),
            default => throw new RuntimeException("Unsupported SMS driver [{$driver}]."),
        };
    }

    private function sendViaTwilio(string $to, string $message): void
    {
        $sid = config('services.sms.twilio.account_sid');
        $token = config('services.sms.twilio.auth_token');
        $from = config('services.sms.twilio.from');

        if (! $sid || ! $token || ! $from) {
            throw new RuntimeException('Twilio SMS credentials are not configured.');
        }

        Http::asForm()
            ->withBasicAuth($sid, $token)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $to,
                'From' => $from,
                'Body' => $message,
            ])
            ->throw();
    }
}
