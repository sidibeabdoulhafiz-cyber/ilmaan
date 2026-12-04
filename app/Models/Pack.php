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
 */
class Pack extends Model
{
    protected $fillable = [
        'entity_id', 'name', 'slug', 'tagline', 'description', 'features', 'price', 'delivery_label',
        'delivery_days', 'logo_proposals', 'revisions_included', 'extra_revision_price', 'tracking_mode',
        'is_featured', 'is_published', 'sort_order',
    ];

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
