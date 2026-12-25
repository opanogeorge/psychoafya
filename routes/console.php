<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Patient follow-up reminders – every morning (runs when `php artisan schedule:run` is called each minute,
// e.g. by Windows Task Scheduler on XAMPP or cron on the server).
Schedule::command('psychoafia:follow-up-reminders')->dailyAt('08:00')->withoutOverlapping();

// Clinician practising-licence reminders (before expiry and on expiry).
Schedule::command('psychoafia:licence-reminders')->dailyAt('07:30')->withoutOverlapping();

// Monthly givers: reminder to give again.
Schedule::call(fn () => \App\Services\Donations::sendMonthlyReminders())->name('donation-reminders')->dailyAt('09:15')->withoutOverlapping();

// Patients not seen N hours after their booked time are offered another consultant.
Schedule::command('psychoafia:referral-offers')->everyTenMinutes()->withoutOverlapping();
