<?php

namespace App\Models;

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
 * @property InvoiceStatus $status
 * @property Carbon|null $due_at
 * @property Carbon|null $paid_at
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $fillable = ['number', 'entity_id', 'user_id', 'quote_id', 'kind', 'amount', 'status', 'due_at', 'paid_at'];

    protected function casts(): array
    {
        return [
            'kind' => InvoiceKind::class,
            'status' => InvoiceStatus::class,
            'amount' => 'integer',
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

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Paid;
    }
}
