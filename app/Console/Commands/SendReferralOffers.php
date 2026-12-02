<?php

namespace App\Console\Commands;

use App\Services\ReferralOffers;
use Illuminate\Console\Command;

class SendReferralOffers extends Command
{
    protected $signature = 'psychoafia:referral-offers';

    protected $description = 'Ask patients not yet seen N hours after their booked time whether they want another consultant.';

    public function handle(): int
    {
        $this->info('Referral offers sent: '.ReferralOffers::sendDue());

        return self::SUCCESS;
    }
}
