<?php

namespace App\Listeners;

use App\Actions\Academy\ConfirmEnrollment as Confirm;
use App\Events\InvoicePaid;

/** A paid enrolment invoice confirms the seat (CDC 12: access only after a verified payment). */
class ConfirmEnrollment
{
    public function __construct(private readonly Confirm $confirm) {}

    public function handle(InvoicePaid $event): void
    {
        $enrollment = $event->invoice->enrollment;
        if ($enrollment !== null) {
            ($this->confirm)($enrollment);
        }
    }
}
