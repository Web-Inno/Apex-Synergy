<?php

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Services\Sms\TextBeeSmsSender;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'otp.sms.textbee.api_key' => 'test-api-key',
        'otp.sms.textbee.device_id' => 'device-123',
        'otp.sms.textbee.base_url' => 'https://api.textbee.dev/api/v1',
        'otp.sms.timeout_seconds' => 5,
    ]);
});

test('textbee driver sends sms through the gateway', function () {
    Http::fake([
        'api.textbee.dev/*' => Http::response(['data' => ['success' => true]], 200),
    ]);

    (new TextBeeSmsSender)->send('+959123456789', 'Your verification code is 123456.');

    Http::assertSent(function ($request) {
        $data = $request->data();

        return $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
            && $request->hasHeader('x-api-key', 'test-api-key')
            && $data['recipients'] === ['+959123456789']
            && $data['message'] === 'Your verification code is 123456.'
            && $data['deviceId'] === 'device-123';
    });
});

test('textbee driver omits deviceId when it is not configured', function () {
    config(['otp.sms.textbee.device_id' => null]);

    Http::fake([
        'api.textbee.dev/*' => Http::response(['data' => ['success' => true]], 200),
    ]);

    (new TextBeeSmsSender)->send('+959123456789', 'Hello');

    Http::assertSent(function ($request) {
        return ! array_key_exists('deviceId', $request->data());
    });
});

test('textbee driver throws when the api key is missing', function () {
    config(['otp.sms.textbee.api_key' => null]);
    Http::fake();

    expect(fn () => (new TextBeeSmsSender)->send('+959123456789', 'Hello'))
        ->toThrow(SmsDeliveryException::class, 'TextBee API key is not configured.');

    Http::assertNothingSent();
});

test('textbee driver throws when the provider rejects the request', function () {
    Http::fake([
        'api.textbee.dev/*' => Http::response(['message' => 'No enabled device to send from'], 400),
    ]);

    expect(fn () => (new TextBeeSmsSender)->send('+959123456789', 'Hello'))
        ->toThrow(SmsDeliveryException::class, 'TextBee rejected the SMS request: No enabled device to send from');
});

test('textbee driver is bound when configured as the sms driver', function () {
    config(['otp.sms.driver' => 'textbee']);

    expect(app(SmsSender::class))->toBeInstanceOf(TextBeeSmsSender::class);
});
