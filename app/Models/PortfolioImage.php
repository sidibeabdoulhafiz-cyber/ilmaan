<?php

namespace App\Models;

use App\Support\ImageConversions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $portfolio_album_id
 * @property string $path
 * @property int $width
 * @property int $height
 * @property array<int, int> $sizes
 * @property string $placeholder
 * @property string|null $alt
 * @property string|null $caption
 * @property int $sort_order
 * @property-read PortfolioAlbum $album
 */
class PortfolioImage extends Model
{
    protected $fillable = ['portfolio_album_id', 'path', 'width', 'height', 'sizes', 'placeholder', 'alt', 'caption', 'sort_order'];

    protected function casts(): array
    {
        return ['sizes' => 'array'];
    }

    protected static function booted(): void
    {
        static::deleted(function (PortfolioImage $image): void {
            ImageConversions::delete($image->path, $image->sizes);
            PortfolioItem::query()->where('cover_image_id', $image->id)->update(['cover_image_id' => null]);
        });
    }

    /** @return BelongsTo<PortfolioAlbum, $this> */
    public function album(): BelongsTo
    {
        return $this->belongsTo(PortfolioAlbum::class, 'portfolio_album_id');
    }

    public function url(?int $width = null): string
    {
        $sizes = $this->sizes;
        $chosen = $width === null ? (int) end($sizes) : (collect($sizes)->first(fn (int $w): bool => $w >= $width) ?? (int) end($sizes));

        return Storage::disk('portfolio')->url($this->path.'-'.$chosen.'.webp');
    }

    public function srcset(): string
    {
        return collect($this->sizes)->map(fn (int $w): string => $this->url($w).' '.$w.'w')->implode(', ');
    }
}
