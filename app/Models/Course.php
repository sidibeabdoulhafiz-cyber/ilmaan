<?php

namespace App\Models;

use App\Models\Concerns\HasCoverImage;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An Academy course of the catalogue (CDC 9.3), sold through its dated sessions.
 *
 * @property int $id
 * @property int $entity_id
 * @property string $title
 * @property string $slug
 * @property string|null $tagline
 * @property string|null $description
 * @property array<int, string>|null $outcomes
 * @property string|null $audience
 * @property string|null $duration_label
 * @property int|null $price
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_published
 * @property int $sort_order
 * @property bool $about_ai
 * @property string|null $cover_path
 * @property array<int, int>|null $cover_sizes
 * @property int|null $cover_width
 * @property int|null $cover_height
 * @property string|null $cover_placeholder
 * @property string|null $cover_alt
 */
class Course extends Model
{
    use HasCoverImage;

    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    protected $fillable = ['entity_id', 'title', 'slug', 'tagline', 'description', 'outcomes', 'audience', 'duration_label', 'price', 'cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder', 'cover_alt', 'seo_title', 'seo_description', 'is_published', 'sort_order', 'about_ai'];

    protected function casts(): array
    {
        return ['cover_sizes' => 'array', 'outcomes' => 'array', 'price' => 'integer', 'is_published' => 'boolean', 'sort_order' => 'integer', 'about_ai' => 'boolean'];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<CourseSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class)->orderBy('starts_at');
    }

    /** @return HasMany<CourseSession, $this> */
    public function upcomingSessions(): HasMany
    {
        return $this->sessions()->upcoming();
    }

    /** @param  Builder<Course>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('title');
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/formations/'.$this->slug);
    }
}
