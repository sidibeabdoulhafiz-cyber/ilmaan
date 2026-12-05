<?php

namespace App\Models;

use App\Enums\PortfolioStatus;
use Database\Factories\PortfolioItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A case study (CDC 10): client, sector, mission, deliverables, testimonial and albums of images.
 *
 * @property int $id
 * @property int $entity_id
 * @property string $slug
 * @property string $title
 * @property string|null $client_name
 * @property string|null $client_logo_path
 * @property string|null $category
 * @property string|null $sector
 * @property string|null $mission
 * @property array<int, string>|null $deliverables
 * @property array<int, string>|null $tags
 * @property Carbon|null $realised_on
 * @property string|null $testimonial
 * @property string|null $testimonial_author
 * @property int|null $cover_image_id
 * @property bool $client_consent
 * @property PortfolioStatus $status
 * @property Carbon|null $published_at
 * @property int $sort_order
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property-read Entity $entity
 * @property-read PortfolioImage|null $cover
 */
class PortfolioItem extends Model
{
    /** @use HasFactory<PortfolioItemFactory> */
    use HasFactory;

    protected $fillable = [
        'entity_id', 'slug', 'title', 'client_name', 'client_logo_path', 'category', 'sector', 'mission', 'deliverables', 'tags',
        'realised_on', 'testimonial', 'testimonial_author', 'cover_image_id', 'client_consent', 'sort_order',
        'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'tags' => 'array',
            'realised_on' => 'date',
            'client_consent' => 'boolean',
            'status' => PortfolioStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<PortfolioAlbum, $this> */
    public function albums(): HasMany
    {
        return $this->hasMany(PortfolioAlbum::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasManyThrough<PortfolioImage, PortfolioAlbum, $this> */
    public function images(): HasManyThrough
    {
        return $this->hasManyThrough(PortfolioImage::class, PortfolioAlbum::class);
    }

    /** @return BelongsTo<PortfolioImage, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(PortfolioImage::class, 'cover_image_id');
    }

    /** @return HasMany<PortfolioReaction, $this> */
    public function reactions(): HasMany
    {
        return $this->hasMany(PortfolioReaction::class);
    }

    /** @return HasMany<PortfolioViewStat, $this> */
    public function viewStats(): HasMany
    {
        return $this->hasMany(PortfolioViewStat::class);
    }

    public function isPublished(): bool
    {
        return $this->status === PortfolioStatus::Published;
    }

    protected static function booted(): void
    {
        // CDC 5: a changed address keeps working through a 301 redirect.
        static::updated(function (PortfolioItem $item): void {
            if ($item->wasChanged('slug')) {
                Redirect::recordMove($item->entity->slug.'/portfolio/'.$item->getOriginal('slug'), $item->entity->slug.'/portfolio/'.$item->slug);
            }
        });
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/portfolio/'.$this->slug);
    }

    public function clientLogoUrl(): ?string
    {
        return $this->client_logo_path !== null ? Storage::disk('portfolio')->url($this->client_logo_path) : null;
    }

    /**
     * What is still missing before publication (CDC 10: client consent, alt text on every image, a cover).
     *
     * @return array<int, string>
     */
    public function publicationBlockers(): array
    {
        $blockers = [];
        if (! $this->client_consent) {
            $blockers[] = 'Cochez « accord de publication du client ».';
        }
        if ($this->images()->count() === 0) {
            $blockers[] = 'Ajoutez au moins une image.';
        }
        if ($this->images()->where(fn (Builder $q) => $q->whereNull('alt')->orWhere('alt', ''))->exists()) {
            $blockers[] = 'Chaque image doit avoir un texte alternatif.';
        }
        if ($this->cover_image_id === null) {
            $blockers[] = 'Choisissez une image de couverture.';
        }

        return $blockers;
    }

    /** @param  Builder<PortfolioItem>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PortfolioStatus::Published->value)->orderBy('sort_order')->orderByDesc('published_at');
    }
}
