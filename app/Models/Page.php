<?php

namespace App\Models;

use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * A page built from blocks in the admin (CDC 6 « Pages : constructeur par blocs », D056).
 *
 * @property int $id
 * @property int $entity_id
 * @property string $title
 * @property string $slug
 * @property array<int, mixed>|null $blocks raw JSON: read it through blockList()
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_published
 * @property Carbon|null $publish_at
 * @property Carbon|null $updated_at
 * @property-read Entity $entity
 */
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /** Single-segment addresses of an entity site that a page may not take. */
    public const RESERVED_SLUGS = ['portfolio', 'brief', 'conseils', 'formulaires', 'produits', 'formations', 'espaces', 'packs', 'liste-attente', 'p'];

    /** Versions kept per page; older ones are removed. */
    public const KEPT_VERSIONS = 30;

    protected $fillable = ['entity_id', 'title', 'slug', 'blocks', 'seo_title', 'seo_description', 'is_published', 'publish_at'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'is_published' => 'boolean', 'publish_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // CDC 6: every saved change of the content is a version one can go back to.
        static::saved(function (Page $page): void {
            if (! $page->wasRecentlyCreated && ! $page->wasChanged(['blocks', 'title'])) {
                return;
            }
            $page->versions()->create(['title' => $page->title, 'blocks' => $page->blocks, 'user_id' => Auth::guard('staff')->id(), 'created_at' => now()]);
            $page->versions()->latest('id')->skip(self::KEPT_VERSIONS)->take(PHP_INT_MAX)->pluck('id')
                ->whenNotEmpty(fn ($ids) => PageVersion::query()->whereIn('id', $ids)->delete());
        });
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class);
    }

    /**
     * Visible to visitors: published, and its scheduled time (if any) has come.
     *
     * @param  Builder<Page>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('is_published', true)->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }

    public function isLive(): bool
    {
        return $this->is_published && ($this->publish_at === null || $this->publish_at->isPast());
    }

    public function publicUrl(): string
    {
        return url($this->entity->slug.'/'.$this->slug);
    }

    /** @return array<int, array{type: string, data: array<string, mixed>}> */
    public function blockList(): array
    {
        return array_values(array_filter((array) $this->blocks, fn (mixed $block): bool => is_array($block) && is_string($block['type'] ?? null) && is_array($block['data'] ?? null)));
    }
}
