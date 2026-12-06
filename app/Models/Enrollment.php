<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A place in a session, for a person or for an organisation's seats (CDC 9.3). Attendance is kept here.
 *
 * @property int $id
 * @property int $course_session_id
 * @property int $user_id
 * @property string|null $organization
 * @property int $seats
 * @property EnrollmentStatus $status
 * @property int|null $invoice_id
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $attended_at
 */
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    protected $fillable = ['course_session_id', 'user_id', 'organization', 'seats', 'status', 'invoice_id', 'confirmed_at', 'attended_at'];

    protected function casts(): array
    {
        return ['status' => EnrollmentStatus::class, 'seats' => 'integer', 'confirmed_at' => 'datetime', 'attended_at' => 'datetime'];
    }

    /** @return BelongsTo<CourseSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return HasOne<Evaluation, $this> */
    public function evaluation(): HasOne
    {
        return $this->hasOne(Evaluation::class);
    }

    /** @return HasOne<Certificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function isConfirmed(): bool
    {
        return $this->status === EnrollmentStatus::Confirmed;
    }
}
