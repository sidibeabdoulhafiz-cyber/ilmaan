<?php

namespace App\Actions\Products;

use App\Enums\LicenseStatus;
use App\Models\ProductLicense;
use App\Notifications\ProductReady;

/** Activates a licence once and tells its holder where to find the product. */
class ActivateLicense
{
    public function __invoke(ProductLicense $license): void
    {
        $activated = ProductLicense::query()->whereKey($license->id)->where('status', LicenseStatus::Pending->value)
            ->update(['status' => LicenseStatus::Active->value, 'activated_at' => now()]);

        $license->refresh();
        if ($activated === 1 && $license->holder !== null) {
            $license->holder->notify(new ProductReady($license));
        }
    }
}
