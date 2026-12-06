<?php

namespace App\Models;

use App\Enums\MobileMoneyOperator;
use App\Enums\ProofStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * CDC 12, plan B: a Mobile Money transfer declared by the client, checked by a manager.
 *
 * @property int $id
 * @property int $invoice_id
 * @property int $user_id
 * @property int|null $payment_id
 * @property MobileMoneyOperator $operator
 * @property string $reference
 * @property int $amount
 * @property string $screenshot_path
 * @property ProofStatus $status
 * @property string|null $rejection_reason
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 * @property-read Invoice $invoice
 * @property-read User $user
 */
class PaymentProof extends Model
{
    protected $fillable = ['invoice_id', 'user_id', 'payment_id', 'operator', 'reference', 'amount', 'screenshot_path', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'operator' => MobileMoneyOperator::class,
            'status' => ProofStatus::class,
            'amount' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (PaymentProof $proof) => Storage::disk('local')->delete($proof->screenshot_path));
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** References are compared without spaces or case. */
    public static function normalizeReference(string $reference): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9.\-]/', '', $reference) ?? '');
    }
}
