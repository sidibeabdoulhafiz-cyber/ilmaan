<?php

namespace App\Listeners;

use App\Actions\Products\ActivateLicense;
use App\Events\InvoicePaid;

/** A paid product invoice activates the licence (CDC 12: delivery only after a verified payment). */
class ActivatePurchasedLicense
{
    public function __construct(private readonly ActivateLicense $activate) {}

    public function handle(InvoicePaid $event): void
    {
        $license = $event->invoice->license;
        if ($license !== null) {
            ($this->activate)($license);
        }
    }
}
