<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('yum:send-payment-reminders')->dailyAt('08:00');
Schedule::command('yum:check-maintenance-renewals --notify-clients')->dailyAt('08:30');
Schedule::command('yum:check-saas-renewals --notify-clients')->dailyAt('08:45');
