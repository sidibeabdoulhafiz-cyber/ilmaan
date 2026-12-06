<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionMode;
use App\Enums\SessionStatus;
use Database\Factories\CourseSessionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A dated session of a course (CDC 9.3): date, length, video link, time zone, international audience.
 *
 * @property int $id
 * @property int $course_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string $timezone
 * @property SessionMode $mode
 * @property string|null $location
 * @property string|null $meeting_url
 * @property int|null $capacity
 * @property int|null $price
 * @property int|null $trainer_id
 * @property SessionStatus $status
 * @property array<int, string>|null $materials
 * @property Carbon|null $evaluation_sent_at
 */
class CourseSession extends Model
{
    /** @use HasFactory<CourseSessionFactory> */
    use HasFactory;

    protected $fillable = ['course_id', 'starts_at', 'ends_at', 'timezone', 'mode', 'location', 'meeting_url', 'capacity', 'price', 'trainer_id', 'status', 'materials', 'evaluation_sent_at'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'mode' => SessionMode::class,
            'status' => SessionStatus::class,
            'materials' => 'array',
            'capacity' => 'integer',
            'price' => 'integer',
            'evaluation_sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<User, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @param  Builder<CourseSession>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', SessionStatus::Scheduled->value)->where('starts_at', '>', now())->orderBy('starts_at');
    }

    /** The price of one seat: the session's own, else the course's; null means on request. */
    public function seatPrice(): ?int
    {
        return $this->price ?? $this->course->price;
    }

    /** Seats held by confirmed enrolments and by those still waiting for their payment. */
    public function seatsTaken(): int
    {
        return (int) $this->enrollments()->where('status', '!=', EnrollmentStatus::Cancelled->value)->sum('seats');
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->seatsTaken());
    }

    public function isOpen(): bool
    {
        return $this->status === SessionStatus::Scheduled && $this->starts_at->isFuture() && $this->seatPrice() !== null && $this->seatsLeft() !== 0;
    }

    /** "Mardi 12 janvier 2027, 09:00 – 12:00 (heure d'Abidjan, GMT)". */
    public function when(): string
    {
        $start = $this->starts_at->copy()->setTimezone($this->timezone)->locale('fr');
        $end = $this->ends_at->copy()->setTimezone($this->timezone);
        $sameDay = $start->isSameDay($end);

        return ucfirst($start->translatedFormat('l j F Y, H:i')).' – '.($sameDay ? $end->format('H:i') : $end->locale('fr')->translatedFormat('l j F Y, H:i'))
            .' ('.$start->format('T').')';
    }
}
