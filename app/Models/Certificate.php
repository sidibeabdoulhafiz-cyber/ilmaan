<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A certificate of attendance with a public verification code (CDC 9.3: PDF with a QR code).
 *
 * @property int $id
 * @property int $enrollment_id
 * @property string $number
 * @property string $verification_code
 * @property Carbon $issued_at
 */
class Certificate extends Model
{
    protected $fillable = ['enrollment_id', 'number', 'verification_code', 'issued_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function verificationUrl(): string
    {
        return route('certificates.verify', $this->verification_code);
    }
}
