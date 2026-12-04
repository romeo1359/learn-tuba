<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('queue:work database --stop-when-empty --max-jobs=100 --max-time=45 --tries=3 --timeout=30')
    ->everyMinute()
    ->withoutOverlapping(1);

Schedule::call(fn () => Cache::put('touba:cron:last_heartbeat', now()->timestamp, now()->addDays(7)))
    ->name('touba-cron-heartbeat')
    ->everyMinute()
    ->withoutOverlapping(1);
