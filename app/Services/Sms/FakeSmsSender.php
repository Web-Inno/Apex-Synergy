<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;

class FakeSmsSender implements SmsSender
{
    /**
     * @var list<array{to: string, message: string}>
     */
    public array $sent = [];

    public bool $shouldFail = false;

    public function send(string $toE164, string $message): void
    {
        if ($this->shouldFail) {
            throw new SmsDeliveryException('Simulated SMS provider failure.');
        }

        $this->sent[] = [
            'to' => $toE164,
            'message' => $message,
        ];
    }

    public function lastCodeFor(string $toE164): ?string
    {
        foreach (array_reverse($this->sent) as $item) {
            if ($item['to'] === $toE164 && preg_match('/\b(\d{6})\b/', $item['message'], $matches)) {
                return $matches[1];
            }
        }

        return null;
    }
}
