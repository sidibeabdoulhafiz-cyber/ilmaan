<?php

namespace App\Models;

use App\Enums\ReferralStatus;
use Database\Factories\ReferralFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An account that signed up with someone's code (CDC 11.2).
 *
 * @property int $id
 * @property int $referral_code_id
 * @property int $referrer_id
 * @property int $referee_id
 * @property ReferralStatus $status
 * @property string|null $signup_ip
 * @property int|null $qualifying_invoice_id
 * @property Carbon|null $qualified_at
 * @property string|null $note
 * @property Carbon $created_at
 */
class Referral extends Model
{
    /** @use HasFactory<ReferralFactory> */
    use HasFactory;

    protected $fillable = ['referral_code_id', 'referrer_id', 'referee_id', 'status', 'signup_ip', 'qualifying_invoice_id', 'qualified_at', 'note'];

    protected $hidden = ['signup_ip'];

    protected function casts(): array
    {
        return ['status' => ReferralStatus::class, 'qualified_at' => 'datetime'];
    }

    /** @return BelongsTo<ReferralCode, $this> */
    public function referralCode(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class);
    }

    /** @return BelongsTo<User, $this> */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function referee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function qualifyingInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'qualifying_invoice_id');
    }

    /** @return HasMany<RewardGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(RewardGrant::class);
    }
}
