<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * CDC 9.2 light preview: WebP, 1 600 px on the longest side, under 300 KB, on the private disk. The original is not kept.
 */
final class PreviewImage
{
    public const MAX_SIDE = 1600;

    public const MAX_BYTES = 300 * 1024;

    public const MAX_PIXELS = 25_000_000;

    /** @param  UploadedFile|string  $file  an upload, or a path on the private disk (deleted once converted) */
    public static function store(UploadedFile|string $file, string $directory): string
    {
        $contents = $file instanceof UploadedFile ? (string) file_get_contents($file->getRealPath()) : (string) Storage::disk('local')->get($file);
        if (is_string($file)) {
            Storage::disk('local')->delete($file);
        }
        $size = $contents === '' ? false : @getimagesizefromstring($contents);
        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw new InvalidArgumentException('Image illisible ou trop grande (25 mégapixels au plus).');
        }
        // Decoding needs about 5 bytes per pixel: make room for a 25 MP photo on small hosting.
        if (self::bytes((string) ini_get('memory_limit')) < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }
        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw new InvalidArgumentException('Image illisible.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::MAX_SIDE / max($width, $height));
        $image = imagescale($source, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagedestroy($source);
        if ($image === false) {
            throw new InvalidArgumentException('Image illisible.');
        }

        $binary = '';
        foreach ([80, 70, 60, 50, 40] as $quality) {
            ob_start();
            imagewebp($image, null, $quality);
            $binary = (string) ob_get_clean();
            if (strlen($binary) <= self::MAX_BYTES) {
                break;
            }
        }
        imagedestroy($image);

        $path = trim($directory, '/').'/'.Str::random(32).'.webp';
        Storage::disk('local')->put($path, $binary);

        return $path;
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
