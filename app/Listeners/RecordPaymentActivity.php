<?php

namespace App\Listeners;

use App\Events\InvoicePaid;
use App\Models\UserActivity;

/** CDC 13: a payment counts as an action on the invoice's entity (branch affinity). */
class RecordPaymentActivity
{
    public function handle(InvoicePaid $event): void
    {
        UserActivity::record($event->invoice->user_id, $event->invoice->entity_id, isAction: true);
    }
}
