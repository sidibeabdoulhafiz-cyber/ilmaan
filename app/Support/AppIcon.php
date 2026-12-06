<?php

namespace App\Support;

use App\Models\Entity;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * CDC 7 (PWA): the home-screen icon, drawn in the portal's colours with the first letter of its name
 * while no icon is uploaded. The letter stays inside the central safe zone, so the icon can be cropped round.
 */
class AppIcon
{
    public const SIZES = [192, 512];

    public static function png(Entity $entity, EntitySettings $settings, int $size): string
    {
        $parts = [
            'letter' => mb_strtoupper(mb_substr(trim($entity->name), 0, 1)) ?: 'I',
            'background' => ShareImage::colour($settings->get('theme.primary'), '#1d5eb8'),
            'text' => ShareImage::colour($settings->get('theme.primary-contrast'), '#ffffff'),
            'accent' => ShareImage::colour($settings->get('theme.accent'), '#f39200'),
            'size' => $size,
        ];
        $path = 'app-icons/'.md5((string) json_encode($parts)).'.png';

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk->put($path, self::draw($parts));
        }

        return (string) $disk->get($path);
    }

    /** @param  array{letter: string, background: array{int, int, int}, text: array{int, int, int}, accent: array{int, int, int}, size: int}  $parts */
    private static function draw(array $parts): string
    {
        $size = $parts['size'];
        $image = imagecreatetruecolor($size, $size);
        if ($image === false) {
            throw new RuntimeException('App icon could not be created.');
        }
        imagefilledrectangle($image, 0, 0, $size, $size, (int) imagecolorallocate($image, ...$parts['background']));

        // The group's two-colour mark: a short accent bar under the letter.
        $bar = (int) round($size * 0.06);
        imagefilledrectangle($image, (int) round($size * 0.38), (int) round($size * 0.70), (int) round($size * 0.62), (int) round($size * 0.70) + $bar, (int) imagecolorallocate($image, ...$parts['accent']));

        $font = resource_path('fonts/poppins/Poppins-Bold.ttf');
        $fontSize = $size * 0.30;
        $box = imagettfbbox($fontSize, 0, $font, $parts['letter']) ?: [0, 0, 0, 0, 0, 0, 0, 0];
        $x = (int) round(($size - abs($box[2] - $box[0])) / 2 - $box[0]);
        imagettftext($image, $fontSize, 0, $x, (int) round($size * 0.62), (int) imagecolorallocate($image, ...$parts['text']), $font, $parts['letter']);

        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }
}
