<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Long-lived Instagram tokens last 60 days and must be refreshed while still
// valid (and at least 24 hours old). Weekly keeps a wide safety margin.
Schedule::command('instagram:refresh-token')->weekly()->withoutOverlapping();
