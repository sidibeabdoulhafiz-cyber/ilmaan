<?php

namespace App\Models;

use App\Enums\AlbumLayout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $portfolio_item_id
 * @property string $title
 * @property AlbumLayout $layout
 * @property int $sort_order
 * @property-read PortfolioItem $item
 */
class PortfolioAlbum extends Model
{
    protected $fillable = ['portfolio_item_id', 'title', 'layout', 'sort_order'];

    protected function casts(): array
    {
        return ['layout' => AlbumLayout::class];
    }

    /** @return BelongsTo<PortfolioItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id');
    }

    /** @return HasMany<PortfolioImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('sort_order')->orderBy('id');
    }
}
