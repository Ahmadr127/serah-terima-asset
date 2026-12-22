<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// SSO sync scheduler (aktifkan setelah SSO_SYNC_ENABLED=true)
Schedule::command('sso:sync')->everyMinute()->withoutOverlapping()->runInBackground();
