<?php

namespace App\Models;

use App\Enums\CreditReason;
use Database\Factories\CreditLedgerEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One line of the ILMAAN credit wallet (CDC 11.2). The ledger is append-only: a line is never changed
 * or deleted, a correction is a new line. Write through App\Actions\Credit\RecordCredit.
 *
 * @property int $id
 * @property int $user_id
 * @property int $amount
 * @property int $balance_after
 * @property CreditReason $reason
 * @property int|null $reward_grant_id
 * @property int|null $invoice_id
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon $created_at
 */
class CreditLedgerEntry extends Model
{
    /** @use HasFactory<CreditLedgerEntryFactory> */
    use HasFactory;

    protected $table = 'credit_ledger';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'amount', 'balance_after', 'reason', 'reward_grant_id', 'invoice_id', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['reason' => CreditReason::class, 'amount' => 'integer', 'balance_after' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The credit ledger is append-only.'));
        static::deleting(fn () => throw new LogicException('The credit ledger is append-only.'));
    }

    /** @return BelongsTo<User, $this> */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<RewardGrant, $this> */
    public function grant(): BelongsTo
    {
        return $this->belongsTo(RewardGrant::class, 'reward_grant_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public static function balanceOf(User $user): int
    {
        return (int) self::query()->where('user_id', $user->id)->latest('id')->value('balance_after');
    }
}
