<?php

namespace App\Models;

use App\Models\Concerns\HasCoverImage;
use Database\Factories\DigitalProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A digital product (CDC 9.3): a private file, an access link revealed to licence holders, or both.
 *
 * @property int $id
 * @property int $entity_id
 * @property string $title
 * @property string $slug
 * @property string|null $tagline
 * @property string|null $description
 * @property array<int, string>|null $features
 * @property int|null $price
 * @property string|null $file_path
 * @property string|null $access_url
 * @property string|null $access_instructions
 * @property int|null $max_downloads
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_published
 * @property int $sort_order
 * @property string|null $cover_path
 * @property array<int, int>|null $cover_sizes
 * @property int|null $cover_width
 * @property int|null $cover_height
 * @property string|null $cover_placeholder
 * @property string|null $cover_alt
 */
class DigitalProduct extends Model
{
    use HasCoverImage;

    /** @use HasFactory<DigitalProductFactory> */
    use HasFactory;

    protected $fillable = ['entity_id', 'title', 'slug', 'tagline', 'description', 'features', 'price', 'file_path', 'access_url', 'access_instructions', 'max_downloads', 'cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder', 'cover_alt', 'seo_title', 'seo_description', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['cover_sizes' => 'array', 'features' => 'array', 'price' => 'integer', 'max_downloads' => 'integer', 'is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<ProductLicense, $this> */
    public function licenses(): HasMany
    {
        return $this->hasMany(ProductLicense::class);
    }

    /** @param  Builder<DigitalProduct>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('title');
    }

    /** Sold online: a price is set (0 = free). */
    public function isForSale(): bool
    {
        return $this->is_published && $this->price !== null;
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/produits/'.$this->slug);
    }
}
