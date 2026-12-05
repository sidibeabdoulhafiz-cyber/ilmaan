<?php

namespace App\Support;

use App\Models\Entity;
use GdImage;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Q40: the picture shown when a page is shared (social networks, messaging), 1200 x 630 px,
 * drawn in the entity's colours with its name and headline while no picture is uploaded in the admin.
 * Each version is drawn once and kept on the private disk; a change of name, colour or headline draws a new one.
 */
class ShareImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /** Raised when the drawing changes, so every stored picture is drawn again. */
    private const DESIGN = 2;

    public static function png(Entity $entity, EntitySettings $settings): string
    {
        $parts = [
            'name' => $entity->name,
            'headline' => self::headline($settings),
            'address' => preg_replace('#^https?://(www\.)?#', '', rtrim(url($entity->publicPath()), '/')) ?? '',
            'background' => self::colour($settings->get('theme.primary'), '#1d5eb8'),
            'text' => self::colour($settings->get('theme.primary-contrast'), '#ffffff'),
            'accent' => self::colour($settings->get('theme.accent'), '#f39200'),
            'design' => self::DESIGN,
        ];
        $path = 'share-images/'.$entity->slug.'-'.md5((string) json_encode($parts)).'.png';

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk->put($path, self::draw($parts));
        }

        return (string) $disk->get($path);
    }

    private static function headline(EntitySettings $settings): string
    {
        foreach (['hero.mobile_title', 'hero.title', 'signature'] as $key) {
            $text = $settings->get($key);
            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }
        }

        return '';
    }

    /** @param  array{name: string, headline: string, address: string, background: array{int, int, int}, text: array{int, int, int}, accent: array{int, int, int}, design: int}  $parts */
    private static function draw(array $parts): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if ($image === false) {
            throw new RuntimeException('Share image could not be created.');
        }
        $background = self::allocate($image, $parts['background']);
        $text = self::allocate($image, $parts['text']);
        $accent = self::allocate($image, $parts['accent']);
        imagefilledrectangle($image, 0, 0, self::WIDTH, self::HEIGHT, $background);

        // A band of the second colour on the right edge: the group's two-colour mark.
        imagefilledrectangle($image, self::WIDTH - 36, 0, self::WIDTH, self::HEIGHT, $accent);

        $bold = resource_path('fonts/poppins/Poppins-Bold.ttf');
        $medium = resource_path('fonts/poppins/Poppins-Medium.ttf');
        $left = 88;
        $maxWidth = self::WIDTH - $left - 140;

        $y = 200;
        foreach (self::wrap($parts['name'], $bold, 76, $maxWidth, 2) as $line) {
            imagettftext($image, 76, 0, $left, $y, $text, $bold, $line);
            $y += 100;
        }

        $y += 10;
        foreach (self::wrap($parts['headline'], $medium, 38, $maxWidth, 3) as $line) {
            imagettftext($image, 38, 0, $left, $y, $text, $medium, $line);
            $y += 58;
        }

        // Where to go: the page address, at the bottom.
        imagettftext($image, 26, 0, $left, self::HEIGHT - 70, $text, $medium, $parts['address']);

        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }

    /** @return array<int, string> at most $maxLines lines; the last one ends with "…" when the text is cut. */
    private static function wrap(string $text, string $font, int $size, int $maxWidth, int $maxLines): array
    {
        $lines = [];
        $current = '';
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($current !== '' && self::width($candidate, $font, $size) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
                if (count($lines) === $maxLines) {
                    $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], ' ,.;:').'…';

                    return $lines;
                }
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private static function width(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box === false ? 0 : abs($box[2] - $box[0]);
    }

    /** @return array{int, int, int} */
    private static function colour(mixed $value, string $fallback): array
    {
        $hex = is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $fallback;

        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    /** @param  array{int, int, int}  $rgb */
    private static function allocate(GdImage $image, array $rgb): int
    {
        return (int) imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
    }
}
