<?php

namespace App\Models;

use App\Enums\LogoType;
use App\Support\LogoImage;
use Database\Factories\LogoBandItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * CDC 6.5: one client or partner logo, shown on the sites of the entities it is attached to.
 *
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property int|null $logo_width
 * @property int|null $logo_height
 * @property string|null $url
 * @property LogoType $type
 * @property int|null $portfolio_item_id
 * @property bool $logo_on_dark
 * @property bool $display_consent
 * @property bool $is_published
 * @property int $sort_order
 */
class LogoBandItem extends Model
{
    /** @use HasFactory<LogoBandItemFactory> */
    use HasFactory;

    /** Where the admin drops a new file, before it is converted into "logos/". */
    public const UPLOADS = 'logos/uploads';

    protected $fillable = [
        'name', 'logo_path', 'logo_width', 'logo_height', 'url', 'type', 'portfolio_item_id', 'logo_on_dark', 'display_consent', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => LogoType::class,
            'logo_on_dark' => 'boolean',
            'display_consent' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Every new logo file is made light and transparent before it is saved; the replaced one is removed.
        static::saving(function (LogoBandItem $item): void {
            if ($item->isDirty('logo_path') && str_starts_with((string) $item->logo_path, self::UPLOADS.'/')) {
                $logo = LogoImage::normalize($item->logo_path, $item->name);
                $item->forceFill(['logo_path' => $logo['path'], 'logo_width' => $logo['width'], 'logo_height' => $logo['height'], 'logo_on_dark' => $logo['light']]);
            }
            $old = $item->getOriginal('logo_path');
            if ($item->isDirty('logo_path') && is_string($old) && $old !== $item->logo_path) {
                Storage::disk('site')->delete($old);
            }
        });
        static::deleted(fn (LogoBandItem $item) => $item->logo_path !== null ? Storage::disk('site')->delete($item->logo_path) : null);
    }

    /** @return BelongsToMany<Entity, $this> */
    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class);
    }

    /** @return BelongsTo<PortfolioItem, $this> */
    public function portfolioItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class);
    }

    /**
     * Shown on the site: published, with the owner's display consent and a logo (CDC 6.5).
     *
     * @param  Builder<LogoBandItem>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)->where('display_consent', true)->whereNotNull('logo_path')->orderBy('sort_order')->orderBy('name');
    }

    /**
     * The logos shown on one entity's site, with their case study for the link.
     *
     * @return Collection<int, LogoBandItem>
     */
    public static function shownOn(Entity $entity): Collection
    {
        return self::query()->visible()->with('portfolioItem')
            ->whereHas('entities', fn (Builder $query) => $query->whereKey($entity->id))->get();
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path !== null ? Storage::disk('site')->url($this->logo_path) : null;
    }

    /** Where a click leads: the matching case study when published, else the logo's own link. */
    public function targetUrl(): ?string
    {
        if ($this->portfolioItem !== null && $this->portfolioItem->isPublished()) {
            return $this->portfolioItem->publicUrl();
        }

        return $this->url;
    }
}
