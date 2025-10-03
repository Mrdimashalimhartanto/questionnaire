<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ✅ Tambahkan schedule expire questionnaire di sini
Schedule::command('questionnaire:expire-instances --chunk=1000')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();