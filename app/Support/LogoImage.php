<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * CDC 6.5: band logos are light (under 15 KB if possible), on a transparent background, with declared sizes.
 * Any uploaded PNG, WebP or JPEG becomes a WebP at most 160 px high and 480 px wide; the original is removed.
 * SVG is not accepted: opened on its own, an SVG file can run script.
 * A light logo on a transparent background (made for dark backgrounds) is flagged, so the site can set it on a dark tile.
 */
final class LogoImage
{
    public const MAX_HEIGHT = 160;

    public const MAX_WIDTH = 480;

    public const TARGET_BYTES = 15 * 1024;

    /** @return array{path: string, width: int, height: int, light: bool} */
    public static function normalize(string $path, ?string $name = null): array
    {
        $disk = Storage::disk('site');
        $contents = (string) $disk->get($path);
        $size = $contents === '' ? false : @getimagesizefromstring($contents);
        if ($size === false || $size[0] * $size[1] > 25_000_000) {
            throw new InvalidArgumentException('Logo illisible ou trop grand.');
        }
        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw new InvalidArgumentException('Logo illisible.');
        }

        $scale = min(1, self::MAX_HEIGHT / $size[1], self::MAX_WIDTH / $size[0]);
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        $bytes = '';
        foreach ([90, 80, 70, 60] as $quality) {
            ob_start();
            imagewebp($target, null, $quality);
            $bytes = (string) ob_get_clean();
            if (strlen($bytes) <= self::TARGET_BYTES) {
                break;
            }
        }

        // The brand name in the file name helps image search.
        $new = 'logos/'.(Str::slug((string) $name) ?: Str::slug(pathinfo($path, PATHINFO_FILENAME))).'-'.Str::random(6).'.webp';
        $disk->put($new, $bytes);
        if ($new !== $path) {
            $disk->delete($path);
        }

        $light = self::isLight($target, $width, $height);
        imagedestroy($target);

        return ['path' => $new, 'width' => $width, 'height' => $height, 'light' => $light];
    }

    /** Mostly white ink on a see-through background: unreadable on a light page. */
    private static function isLight(\GdImage $image, int $width, int $height): bool
    {
        $step = max(1, (int) floor(sqrt($width * $height / 4000)));
        $total = $clear = $luminance = 0;
        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                $color = imagecolorat($image, $x, $y);
                $total++;
                if ((($color >> 24) & 0x7F) > 96) {
                    $clear++;

                    continue;
                }
                $luminance += 0.2126 * (($color >> 16) & 0xFF) + 0.7152 * (($color >> 8) & 0xFF) + 0.0722 * ($color & 0xFF);
            }
        }
        $opaque = $total - $clear;

        return $opaque > 0 && $clear / $total >= 0.1 && $luminance / $opaque > 200;
    }
}
