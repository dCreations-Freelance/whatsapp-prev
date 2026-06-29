<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('preventa:reminders --stage=first')
    ->dailyAt((string) config('preventa.reminders.first_hour', '09:00'))
    ->timezone((string) config('preventa.reminders.timezone', 'Europe/Madrid'))
    ->name('preventa:reminders-first')
    ->withoutOverlapping(30);

Schedule::command('preventa:reminders --stage=second')
    ->dailyAt((string) config('preventa.reminders.second_hour', '14:00'))
    ->timezone((string) config('preventa.reminders.timezone', 'Europe/Madrid'))
    ->name('preventa:reminders-second')
    ->withoutOverlapping(30);
