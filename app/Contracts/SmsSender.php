<?php

namespace App\Contracts;

use App\Exceptions\SmsDeliveryException;

interface SmsSender
{
    /**
     * Send an SMS message to an E.164 formatted phone number.
     *
     * @throws SmsDeliveryException
     */
    public function send(string $toE164, string $message): void;
}
