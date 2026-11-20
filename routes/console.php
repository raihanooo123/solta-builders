<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// UK GDPR retention for quote requests (periods in Site settings).
Schedule::command('solta:lead-retention')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
