<?php

namespace App\Models;

use App\Enums\TrackingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $entity_id
 * @property string $name
 * @property string $slug
 * @property string|null $tagline
 * @property string|null $description
 * @property array<int, string>|null $features
 * @property int|null $price
 * @property string|null $delivery_label
 * @property int|null $delivery_days
 * @property int|null $logo_proposals
 * @property int $revisions_included
 * @property int|null $extra_revision_price
 * @property TrackingMode $tracking_mode
 * @property bool $is_featured
 * @property bool $is_published
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
class Pack extends Model
{
    protected $fillable = [
        'entity_id', 'name', 'slug', 'tagline', 'description', 'features', 'price', 'delivery_label',
        'delivery_days', 'logo_proposals', 'revisions_included', 'extra_revision_price', 'tracking_mode',
        'is_featured', 'is_published', 'sort_order', 'seo_title', 'seo_description',
    ];

    protected static function booted(): void
    {
        // CDC 5: a changed address keeps working through a 301 redirect.
        static::updated(function (Pack $pack): void {
            if ($pack->wasChanged('slug')) {
                $entity = $pack->entity;
                Redirect::recordMove($entity->slug.'/packs/'.$pack->getOriginal('slug'), $entity->slug.'/packs/'.$pack->slug);
            }
        });
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/packs/'.$this->slug);
    }

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'price' => 'integer',
            'tracking_mode' => TrackingMode::class,
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<PackOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(PackOption::class)->orderBy('sort_order');
    }

    /** @param  Builder<Pack>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order');
    }
}
