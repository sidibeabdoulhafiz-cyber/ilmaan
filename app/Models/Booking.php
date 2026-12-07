<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PriceUnit;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CDC 9.4: a booking request for a space; the event quote and its deposit confirm it.
 *
 * @property int $id
 * @property string $number
 * @property int $entity_id
 * @property int $space_id
 * @property int $user_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int|null $guests
 * @property string|null $event_type
 * @property string|null $message
 * @property BookingStatus $status
 * @property int|null $quote_id
 * @property string|null $decline_reason
 * @property Carbon|null $confirmed_at
 * @property Carbon $created_at
 * @property-read Space $space
 * @property-read User $client
 * @property-read Quote|null $quote
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = ['number', 'entity_id', 'space_id', 'user_id', 'starts_at', 'ends_at', 'guests', 'event_type', 'message', 'status', 'quote_id', 'decline_reason', 'confirmed_at'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'guests' => 'integer',
            'status' => BookingStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<Space, $this> */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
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

    /** Number of units the quote counts: started hours, days, nights, or one event. */
    public function units(): int
    {
        return match ($this->space->price_unit) {
            PriceUnit::Hour => max(1, (int) ceil($this->starts_at->diffInMinutes($this->ends_at) / 60)),
            PriceUnit::Day => max(1, (int) ceil($this->starts_at->diffInHours($this->ends_at) / 24)),
            PriceUnit::Night => max(1, (int) round($this->starts_at->copy()->startOfDay()->diffInDays($this->ends_at->copy()->startOfDay()))),
            PriceUnit::Event => 1,
        };
    }

    /** "Samedi 14 mars 2026, 10 h – 14 h" or "Du 14 au 16 mars 2026". */
    public function when(): string
    {
        $start = $this->starts_at->copy()->locale('fr');
        $end = $this->ends_at->copy()->locale('fr');
        if ($this->space->price_unit->usesTimes()) {
            return ucfirst($start->translatedFormat('l j F Y')).', '.$start->format('H\hi').' – '.$end->format('H\hi');
        }
        // Day bookings end at midnight after the last day; nights end on the departure day.
        $last = $this->space->price_unit === PriceUnit::Day ? $end->copy()->subSecond() : $end;

        return $start->isSameDay($last) ? ucfirst($start->translatedFormat('l j F Y'))
            : 'Du '.$start->translatedFormat('j F Y').' au '.$last->translatedFormat('j F Y');
    }

    public function isFree(): bool
    {
        return $this->space->isFree($this->starts_at, $this->ends_at, $this->id);
    }
}
