<?php

namespace App\Models\Concerns;

use App\Support\ImageConversions;
use Illuminate\Support\Facades\Storage;

/**
 * A WebP cover stored in several widths on the portfolio disk (cover_path, cover_sizes).
 *
 * @property string|null $cover_path
 * @property array<int, int>|null $cover_sizes
 */
trait HasCoverImage
{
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
}
