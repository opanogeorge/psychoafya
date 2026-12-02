<?php

namespace App\Console\Commands;

use App\Services\TreatmentPlan;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'psychoafia:follow-up-reminders';

    protected $description = 'Email/SMS patients whose follow-up review is coming up (Settings → Notifications → Follow-up reminder).';

    public function handle(): int
    {
        $sent = TreatmentPlan::sendDueReminders();
        $this->info("Follow-up reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
