<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\DeliveryPartnerRegisterController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\OtpAuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RegistrationVerificationController;
use App\Http\Controllers\Auth\RestaurantRegisterController;
use App\Http\Controllers\Auth\SmsOtpController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('register/restaurant', [RestaurantRegisterController::class, 'create'])
        ->name('register.restaurant');

    Route::post('register/restaurant', [RestaurantRegisterController::class, 'store'])
        ->name('register.restaurant.store');

    Route::get('register/delivery-partner', [DeliveryPartnerRegisterController::class, 'create'])
        ->name('register.delivery-partner');

    Route::post('register/delivery-partner', [DeliveryPartnerRegisterController::class, 'store'])
        ->name('register.delivery-partner.store');

    Route::get('register/verify/{token}', [RegistrationVerificationController::class, 'show'])
        ->name('register.verify.show');

    Route::post('register/verify/{token}/email', [RegistrationVerificationController::class, 'verifyEmail'])
        ->middleware('throttle:10,1')
        ->name('register.verify.email');

    Route::post('register/verify/{token}/phone', [RegistrationVerificationController::class, 'verifyPhone'])
        ->middleware('throttle:10,1')
        ->name('register.verify.phone');

    Route::post('register/verify/{token}/resend', [RegistrationVerificationController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('register.verify.resend');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');

    Route::get('auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->name('social.redirect');

    Route::get('auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->name('social.callback');

    Route::get('login/otp', [OtpAuthController::class, 'showRequestForm'])
        ->name('otp.request');

    Route::post('login/otp', [OtpAuthController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('otp.send');

    Route::get('login/otp/verify', [OtpAuthController::class, 'showVerifyForm'])
        ->name('otp.verify.form');

    Route::post('login/otp/verify', [OtpAuthController::class, 'verifyOtp'])
        ->middleware('throttle:10,1')
        ->name('otp.verify');

    Route::post('auth/sms-otp/request', [SmsOtpController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('sms-otp.send');

    Route::post('auth/sms-otp/verify', [SmsOtpController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('sms-otp.verify');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
