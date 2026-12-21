<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;

class UnavailableSmsSender implements SmsSender
{
    public function send(string $toE164, string $message): void
    {
        throw new SmsDeliveryException('SMS delivery provider is not configured.');
    }
}
