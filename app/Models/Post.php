<?php

namespace App\Models;

use App\Support\ImageConversions;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * CDC 5: an article of an entity's « Conseils » blog.
 *
 * @property int $id
 * @property int $entity_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $cover_path
 * @property array<int, int>|null $cover_sizes
 * @property int|null $cover_width
 * @property int|null $cover_height
 * @property string|null $cover_placeholder
 * @property string|null $cover_alt
 * @property array<int, int>|null $related_post_ids
 * @property bool $is_published
 * @property Carbon|null $published_at
 * @property int|null $author_id
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property Carbon $updated_at
 * @property-read Entity $entity
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = [
        'entity_id', 'title', 'slug', 'excerpt', 'body', 'cover_path', 'cover_sizes', 'cover_width', 'cover_height', 'cover_placeholder',
        'cover_alt', 'related_post_ids', 'is_published', 'published_at', 'author_id', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'cover_sizes' => 'array',
            'related_post_ids' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (Post $post): void {
            $post->forgetCover();
        });
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Published, and its publication date reached; newest first.
     *
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', now())->orderByDesc('published_at')->orderByDesc('id');
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/conseils/'.$this->slug);
    }

    public function bodyHtml(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** About 200 words a minute, never less than one. */
    public function readingMinutes(): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags($this->bodyHtml())), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) round(count($words) / 200));
    }

    public function summary(): string
    {
        return $this->excerpt ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->bodyHtml())) ?? ''), 160);
    }

    public function coverUrl(?int $width = null): ?string
    {
        $sizes = $this->cover_sizes ?? [];
        if ($this->cover_path === null || $sizes === []) {
            return null;
        }
        $chosen = $width === null ? (int) end($sizes) : (collect($sizes)->first(fn (int $w): bool => $w >= $width) ?? (int) end($sizes));

        return Storage::disk('portfolio')->url($this->cover_path.'-'.$chosen.'.webp');
    }

    public function coverSrcset(): string
    {
        return collect($this->cover_sizes ?? [])->map(fn (int $w): string => $this->coverUrl($w).' '.$w.'w')->implode(', ');
    }

    public function forgetCover(): void
    {
        if ($this->cover_path !== null) {
            ImageConversions::delete($this->cover_path, $this->cover_sizes ?? []);
        }
    }

    /**
     * The articles chosen in the admin (published ones, same order), completed with the entity's latest.
     *
     * @return Collection<int, Post>
     */
    public function related(int $count = 3): Collection
    {
        $chosen = array_values(array_diff(array_map('intval', $this->related_post_ids ?? []), [$this->id]));
        $posts = Post::query()->published()->whereKey($chosen)->with('entity')->get()
            ->sortBy(fn (Post $post): int => (int) array_search($post->id, $chosen, true))->values();

        if ($posts->count() < $count) {
            $posts = $posts->concat(Post::query()->published()->where('entity_id', $this->entity_id)
                ->whereKeyNot([$this->id, ...$posts->modelKeys()])->with('entity')->limit($count - $posts->count())->get());
        }

        return new Collection($posts->take($count)->all());
    }
}
