<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Services\SiteSettingsService;
use App\Services\Sms\FakeSmsSender;
use App\Services\Sms\TextBeeSmsSender;
use App\Services\Sms\UnavailableSmsSender;
use App\Services\Sms\WebhookSmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, function () {
            return match (config('otp.sms.driver')) {
                'webhook' => new WebhookSmsSender,
                'textbee' => new TextBeeSmsSender,
                'fake' => new FakeSmsSender,
                default => new UnavailableSmsSender,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        View::composer(['pages.public.*', 'components.huhu-logo'], function ($view) {
            $view->with('siteSettings', app(SiteSettingsService::class)->publicSettings());
        });

        RateLimiter::for('ai-assistant', function (Request $request) {
            if ($request->user()) {
                return Limit::perMinute(max(1, (int) config('ai.customer_rate_limit_per_minute', 20)))
                    ->by('ai:user:'.$request->user()->id);
            }

            return Limit::perMinute(max(1, (int) config('ai.guest_rate_limit_per_minute', 10)))
                ->by('ai:guest:'.$request->ip());
        });
    }
}
