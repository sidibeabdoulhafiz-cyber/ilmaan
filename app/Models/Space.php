<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PriceUnit;
use App\Enums\SpaceKind;
use App\Models\Concerns\HasCoverImage;
use Database\Factories\SpaceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * CDC 9.4: a space or service Sawa rents out (field, room, event venue), with its calendar.
 *
 * @property int $id
 * @property int $entity_id
 * @property SpaceKind $kind
 * @property string $name
 * @property string $slug
 * @property string|null $summary
 * @property string|null $description
 * @property int|null $capacity
 * @property int|null $price
 * @property PriceUnit $price_unit
 * @property int $deposit_percent
 * @property int|null $cover_width
 * @property int|null $cover_height
 * @property string|null $cover_placeholder
 * @property string|null $cover_alt
 * @property bool $is_published
 * @property int $sort_order
 * @property-read Entity $entity
 */
class Space extends Model
{
    use HasCoverImage;

    /** @use HasFactory<SpaceFactory> */
    use HasFactory;

    /** How far ahead the public calendar shows taken dates. */
    public const CALENDAR_DAYS = 90;

    protected $fillable = [
        'entity_id', 'kind', 'name', 'slug', 'summary', 'description', 'capacity', 'price', 'price_unit', 'deposit_percent',
        'cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder', 'cover_alt', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'kind' => SpaceKind::class,
            'price_unit' => PriceUnit::class,
            'cover_sizes' => 'array',
            'capacity' => 'integer',
            'price' => 'integer',
            'deposit_percent' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Space $space) => $space->images->each->delete());
        static::deleted(fn (Space $space) => $space->forgetCover());
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<SpaceImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(SpaceImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<SpaceClosure, $this> */
    public function closures(): HasMany
    {
        return $this->hasMany(SpaceClosure::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @param  Builder<Space>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('name');
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/espaces/'.$this->slug);
    }

    /** Taken when a closure or a confirmed booking overlaps the period (end excluded). */
    public function isFree(Carbon $from, Carbon $to, ?int $ignoreBookingId = null): bool
    {
        return ! $this->closures()->where('starts_at', '<', $to)->where('ends_at', '>', $from)->exists()
            && ! $this->bookings()->where('status', BookingStatus::Confirmed)->where('starts_at', '<', $to)->where('ends_at', '>', $from)
                ->when($ignoreBookingId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreBookingId))->exists();
    }

    /**
     * The coming periods already taken, merged and sorted: the public calendar (no reason or client shown).
     *
     * @return Collection<int, array{from: Carbon, to: Carbon}>
     */
    public function takenPeriods(int $days = self::CALENDAR_DAYS): Collection
    {
        $from = now();
        $until = now()->addDays($days);
        $periods = $this->closures()->where('ends_at', '>', $from)->where('starts_at', '<', $until)->get(['starts_at', 'ends_at'])
            ->concat($this->bookings()->where('status', BookingStatus::Confirmed)->where('ends_at', '>', $from)->where('starts_at', '<', $until)->get(['starts_at', 'ends_at']))
            ->map(fn (Model $p): array => ['from' => Carbon::parse($p->getAttribute('starts_at')), 'to' => Carbon::parse($p->getAttribute('ends_at'))])
            ->sortBy(fn (array $p): int => $p['from']->getTimestamp())->values();

        return $periods->reduce(function (Collection $merged, array $period): Collection {
            $last = $merged->last();
            if ($last !== null && $period['from']->lte($last['to'])) {
                $merged->put($merged->count() - 1, ['from' => $last['from'], 'to' => $period['to']->max($last['to'])]);

                return $merged;
            }

            return $merged->push($period);
        }, collect());
    }
}
