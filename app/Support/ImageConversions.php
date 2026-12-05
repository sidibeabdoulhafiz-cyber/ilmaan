<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * CDC 10: portfolio images re-encoded to WebP at 480, 1 200 and 2 000 px (never enlarged), with a tiny blurred placeholder.
 * Re-encoding drops every EXIF field (location, device). Phone photos are turned upright first.
 */
final class ImageConversions
{
    /** @var array<int, int> */
    public const WIDTHS = [480, 1200, 2000];

    public const MAX_PIXELS = 40_000_000;

    /**
     * @param  string  $sourcePath  path on the private disk (deleted once converted)
     * @return array{path: string, width: int, height: int, sizes: array<int, int>, placeholder: string}
     */
    public static function store(string $sourcePath, string $directory, string $disk = 'portfolio'): array
    {
        $contents = (string) Storage::disk('local')->get($sourcePath);
        $info = $contents === '' ? false : @getimagesizefromstring($contents);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            Storage::disk('local')->delete($sourcePath);
            throw new InvalidArgumentException('Image illisible ou trop grande (40 mégapixels au plus).');
        }
        if (self::bytes((string) ini_get('memory_limit')) < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            Storage::disk('local')->delete($sourcePath);
            throw new InvalidArgumentException('Image illisible.');
        }
        $image = self::upright($image, $contents, (int) $info[2]);
        Storage::disk('local')->delete($sourcePath);

        $width = imagesx($image);
        $height = imagesy($image);
        $base = trim($directory, '/').'/'.Str::lower(Str::random(24));
        $sizes = [];
        foreach (self::WIDTHS as $target) {
            $w = min($target, $width);
            if (in_array($w, $sizes, true)) {
                break;
            }
            $scaled = imagescale($image, $w, max(1, (int) round($height * $w / $width)));
            if ($scaled === false) {
                continue;
            }
            Storage::disk($disk)->put($base.'-'.$w.'.webp', self::webp($scaled, 82));
            imagedestroy($scaled);
            $sizes[] = $w;
        }

        $tiny = imagescale($image, 24, max(1, (int) round($height * 24 / $width)));
        $placeholder = $tiny === false ? '' : 'data:image/webp;base64,'.base64_encode(self::webp($tiny, 40));
        if ($tiny !== false) {
            imagedestroy($tiny);
        }
        imagedestroy($image);

        $largest = (int) end($sizes);

        return ['path' => $base, 'width' => $largest, 'height' => (int) round($height * $largest / $width), 'sizes' => $sizes, 'placeholder' => $placeholder];
    }

    /** @param  array<int, int>  $sizes */
    public static function delete(string $path, array $sizes, string $disk = 'portfolio'): void
    {
        Storage::disk($disk)->delete(array_map(fn (int $w): string => $path.'-'.$w.'.webp', $sizes));
    }

    private static function webp(\GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }

    private static function upright(\GdImage $image, string $contents, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        imagedestroy($image);

        return $rotated;
    }

    private static function bytes(string $limit): int
    {
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }
        $value = (int) $limit;

        return match (strtolower(substr($limit, -1))) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
