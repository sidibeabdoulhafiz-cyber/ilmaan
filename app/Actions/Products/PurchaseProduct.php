<?php

namespace App\Actions\Products;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Enums\LicenseStatus;
use App\Models\DigitalProduct;
use App\Models\Invoice;
use App\Models\ProductLicense;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CDC 9.3: buying a digital product issues an invoice; the licence is activated by the verified
 * payment (never before). A free product is activated at once. A second purchase returns the first.
 */
class PurchaseProduct
{
    public function __construct(private readonly ActivateLicense $activate) {}

    public function __invoke(User $user, DigitalProduct $product): ProductLicense
    {
        if (! $product->isForSale()) {
            throw ValidationException::withMessages(['product' => __('products.not_for_sale')]);
        }

        $license = DB::transaction(function () use ($user, $product): ProductLicense {
            User::query()->lockForUpdate()->find($user->id); // one purchase at a time per client
            $existing = ProductLicense::query()->where('digital_product_id', $product->id)->where('user_id', $user->id)
                ->where('status', '!=', LicenseStatus::Revoked->value)->first();
            if ($existing !== null) {
                return $existing;
            }

            $invoice = $product->price > 0 ? Invoice::query()->create([
                'number' => DocumentNumber::next('invoices', 'FAC'),
                'entity_id' => $product->entity_id,
                'user_id' => $user->id,
                'kind' => InvoiceKind::Full,
                'amount' => $product->price,
                'status' => InvoiceStatus::Unpaid,
                'due_at' => now()->addDays(7)->toDateString(),
            ]) : null;

            return ProductLicense::query()->create([
                'digital_product_id' => $product->id,
                'user_id' => $user->id,
                'invoice_id' => $invoice?->id,
                'code' => ProductLicense::newCode(),
                'status' => LicenseStatus::Pending,
            ]);
        });

        if ($license->invoice_id === null && $license->status === LicenseStatus::Pending) {
            ($this->activate)($license);
        }

        return $license->refresh();
    }
}
