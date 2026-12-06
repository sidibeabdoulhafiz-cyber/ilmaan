<?php

namespace App\Models;

use App\Actions\Credit\ReturnInvoiceCredit;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $number
 * @property int $entity_id
 * @property int $user_id
 * @property int|null $quote_id
 * @property InvoiceKind $kind
 * @property int $amount
 * @property int $credit_used
 * @property InvoiceStatus $status
 * @property Carbon|null $due_at
 * @property Carbon|null $paid_at
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $fillable = ['number', 'entity_id', 'user_id', 'quote_id', 'kind', 'amount', 'credit_used', 'status', 'due_at', 'paid_at'];

    protected static function booted(): void
    {
        // Credit used on an invoice that is cancelled goes back to the wallet.
        static::updated(function (Invoice $invoice): void {
            if ($invoice->wasChanged('status') && $invoice->status === InvoiceStatus::Cancelled && $invoice->credit_used > 0) {
                app(ReturnInvoiceCredit::class)($invoice);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'kind' => InvoiceKind::class,
            'status' => InvoiceStatus::class,
            'amount' => 'integer',
            'credit_used' => 'integer',
            'due_at' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Quote, $this> */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** @return HasOne<Enrollment, $this> */
    public function enrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class);
    }

    /** @return HasOne<ProductLicense, $this> */
    public function license(): HasOne
    {
        return $this->hasOne(ProductLicense::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<PaymentProof, $this> */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    /** What is left to pay online once the credit is deducted. */
    public function amountDue(): int
    {
        return max(0, $this->amount - $this->credit_used);
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Paid;
    }
}
