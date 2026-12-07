<?php

namespace App\Models;

use App\Enums\TrackingMode;
use App\Models\Concerns\HasCoverImage;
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
 * @property int|null $pack_category_id
 * @property string|null $volume_label
 * @property-read PackCategory|null $category
 * @property int|null $brief_template_id
 * @property-read BriefTemplate|null $briefTemplate
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $cover_path
 * @property array<int, int>|null $cover_sizes
 * @property int|null $cover_width
 * @property int|null $cover_height
 * @property string|null $cover_placeholder
 * @property string|null $cover_alt
 */
class Pack extends Model
{
    use HasCoverImage;

    protected $fillable = [
        'entity_id', 'pack_category_id', 'brief_template_id', 'name', 'slug', 'tagline', 'description', 'features', 'price', 'delivery_label',
        'delivery_days', 'logo_proposals', 'revisions_included', 'extra_revision_price', 'tracking_mode',
        'is_featured', 'is_published', 'sort_order', 'cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder', 'cover_alt', 'seo_title', 'seo_description', 'volume_label',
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
        return ['cover_sizes' => 'array',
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

    /** @return BelongsTo<PackCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PackCategory::class, 'pack_category_id');
    }

    /** @return BelongsTo<BriefTemplate, $this> */
    public function briefTemplate(): BelongsTo
    {
        return $this->belongsTo(BriefTemplate::class);
    }

    /**
     * The questionnaire this pack opens: its own, or the only one of its category. Null when the client must choose.
     */
    public function directBriefTemplate(): ?BriefTemplate
    {
        $own = $this->briefTemplate;
        if ($own !== null && $own->is_active) {
            return $own;
        }
        $linked = $this->category?->briefTemplates->where('is_active', true)->values();

        return $linked !== null && $linked->count() === 1 ? $linked->first() : null;
    }

    /**
     * Packs offered with a brief questionnaire: those of the categories linked to it, or all when it has none.
     *
     * @param  Builder<Pack>  $query
     */
    public function scopeForBriefTemplate(Builder $query, int $briefTemplateId): void
    {
        $categoryIds = PackCategory::query()
            ->whereHas('briefTemplates', fn (Builder $q) => $q->whereKey($briefTemplateId))->pluck('id');

        $query->when($categoryIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('pack_category_id', $categoryIds));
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
