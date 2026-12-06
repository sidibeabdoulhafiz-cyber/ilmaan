<?php

namespace App\Actions\Products;

use App\Enums\LicenseStatus;
use App\Models\ProductLicense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** CDC 9.3: an access code handed out by the team gives its holder the product, once. */
class RedeemAccessCode
{
    public function __invoke(User $user, string $code): ProductLicense
    {
        return DB::transaction(function () use ($user, $code): ProductLicense {
            $license = ProductLicense::query()->where('code', ProductLicense::normalize($code))->lockForUpdate()->first();

            if ($license === null || $license->status === LicenseStatus::Revoked || $license->invoice_id !== null) {
                throw ValidationException::withMessages(['code' => __('products.code_unknown')]);
            }
            if ($license->user_id === $user->id) {
                return $license;
            }
            if ($license->user_id !== null) {
                throw ValidationException::withMessages(['code' => __('products.code_used')]);
            }
            $alreadyHeld = ProductLicense::query()->where('digital_product_id', $license->digital_product_id)->where('user_id', $user->id)
                ->where('status', LicenseStatus::Active->value)->exists();
            if ($alreadyHeld) {
                throw ValidationException::withMessages(['code' => __('products.already_held')]); // the code stays free for someone else
            }

            $license->forceFill(['user_id' => $user->id, 'status' => LicenseStatus::Active, 'activated_at' => now()])->save();

            return $license;
        });
    }
}
