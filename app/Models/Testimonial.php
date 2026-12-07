<?php

namespace App\Models;

use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A client testimonial on an entity's home page (CDC 2.1 « témoignages », D054).
 *
 * @property int $id
 * @property int $entity_id
 * @property string $author_name
 * @property string|null $author_role
 * @property string $quote
 * @property string|null $photo_path
 * @property int|null $rating
 * @property bool $display_consent
 * @property bool $is_published
 * @property int $sort_order
 * @property-read Entity $entity
 */
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    protected $fillable = ['entity_id', 'author_name', 'author_role', 'quote', 'photo_path', 'rating', 'display_consent', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'display_consent' => 'boolean', 'is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function (Testimonial $testimonial): void {
            $old = $testimonial->getOriginal('photo_path');
            if ($testimonial->isDirty('photo_path') && is_string($old) && $old !== '') {
                Storage::disk('site')->delete($old);
            }
        });
        static::deleted(function (Testimonial $testimonial): void {
            if ($testimonial->photo_path !== null) {
                Storage::disk('site')->delete($testimonial->photo_path);
            }
        });
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Shown on the site: published with the author's consent.
     *
     * @param  Builder<Testimonial>  $query
     */
    public function scopeShown(Builder $query): void
    {
        $query->where('is_published', true)->where('display_consent', true)->orderBy('sort_order')->orderBy('id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('site')->url($this->photo_path) : null;
    }

    /** Initials for the round placeholder when there is no photo. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->author_name)) ?: [])->filter()->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }
}
