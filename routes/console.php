<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('delivery:prune-locations')->daily();
Schedule::command('ai:prune-data')->daily();
Schedule::command('delivery:process-dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('growth:sync-schedules')->hourly();
Schedule::command('subscriptions:sync-expiry')->hourly();
Schedule::command('orders:expire-abandoned')->everyMinute();
Schedule::command('settlements:generate --frequency=daily')->dailyAt('00:15')->timezone('Asia/Yangon')->withoutOverlapping();
Schedule::command('settlements:generate --frequency=weekly')->weeklyOn(1, '00:30')->timezone('Asia/Yangon')->withoutOverlapping();
Schedule::command('settlements:generate --frequency=monthly')->monthlyOn(1, '00:45')->timezone('Asia/Yangon')->withoutOverlapping();
