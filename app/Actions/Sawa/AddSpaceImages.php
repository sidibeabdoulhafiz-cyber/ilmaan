<?php

namespace App\Actions\Sawa;

use App\Models\Space;
use App\Models\SpaceImage;
use App\Support\ImageConversions;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Several photos at once: each is converted to WebP, then shown once its description is written. */
class AddSpaceImages
{
    /**
     * @param  array<int, string>  $paths  uploaded files on the private disk, in the chosen order
     * @return array<int, SpaceImage>
     */
    public function __invoke(Space $space, array $paths): array
    {
        $order = (int) $space->images()->max('sort_order');
        $created = [];
        $errors = [];
        foreach (array_values($paths) as $path) {
            try {
                $converted = ImageConversions::store($path, 'spaces/'.$space->id);
            } catch (InvalidArgumentException $e) {
                $errors[] = basename($path).' : '.$e->getMessage();

                continue;
            }
            $created[] = $space->images()->create([...$converted, 'sort_order' => ++$order]);
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['photos' => implode(' ', $errors)]);
        }

        return $created;
    }
}
