<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invoice_id
 * @property string $gateway
 * @property string $idempotency_key
 * @property string|null $provider_session_id
 * @property string|null $provider_payment_id
 * @property int $amount
 * @property string $currency
 * @property string|null $charged
 * @property string|null $fee
 * @property string|null $net_amount
 * @property PaymentStatus $status
 * @property string|null $checkout_url
 * @property Carbon|null $expires_at
 * @property Carbon|null $verified_at
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'invoice_id', 'gateway', 'idempotency_key', 'provider_session_id', 'provider_payment_id', 'amount', 'currency',
        'charged', 'fee', 'net_amount', 'status', 'checkout_url', 'expires_at', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isReusable(): bool
    {
        return $this->status === PaymentStatus::Pending
            && $this->checkout_url !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
