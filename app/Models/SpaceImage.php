<?php

namespace App\Models;

use App\Support\ImageConversions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo of a Sawa space, converted to WebP in several widths (CDC 10 image rules).
 *
 * @property int $id
 * @property int $space_id
 * @property string $path
 * @property int $width
 * @property int $height
 * @property array<int, int> $sizes
 * @property string $placeholder
 * @property string|null $alt
 * @property string|null $caption
 * @property int $sort_order
 */
class SpaceImage extends Model
{
    protected $fillable = ['space_id', 'path', 'width', 'height', 'sizes', 'placeholder', 'alt', 'caption', 'sort_order'];

    protected function casts(): array
    {
        return ['sizes' => 'array', 'width' => 'integer', 'height' => 'integer', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (SpaceImage $image) => ImageConversions::delete($image->path, $image->sizes));
    }

    /** @return BelongsTo<Space, $this> */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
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
