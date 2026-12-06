<?php

namespace App\Listeners;

use App\Actions\Referrals\QualifyReferral;
use App\Events\InvoicePaid;

/** CDC 11.2: a referral is rewarded only after the referee's first complete payment. */
class QualifyReferralOnPayment
{
    public function __construct(private readonly QualifyReferral $qualify) {}

    public function handle(InvoicePaid $event): void
    {
        ($this->qualify)($event->invoice);
    }
}
