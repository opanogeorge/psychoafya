<?php

namespace App\Console\Commands;

use App\Services\LicenseTracker;
use Illuminate\Console\Command;

class SendLicenseReminders extends Command
{
    protected $signature = 'psychoafia:licence-reminders';

    protected $description = 'Remind clinicians whose practising licence is about to expire or has expired.';

    public function handle(): int
    {
        $this->info('Licence reminders sent: '.LicenseTracker::sendReminders());

        return self::SUCCESS;
    }
}
