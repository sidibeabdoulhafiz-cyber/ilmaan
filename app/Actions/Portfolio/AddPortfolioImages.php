<?php

namespace App\Actions\Portfolio;

use App\Models\PortfolioAlbum;
use App\Models\PortfolioImage;
use App\Support\ImageConversions;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Multiple upload into an album: each file is converted, then waits for its alt text. The first image becomes the cover if none is set. */
class AddPortfolioImages
{
    /**
     * @param  array<int, string>  $paths  uploaded files on the private disk, in the chosen order
     * @return array<int, PortfolioImage>
     */
    public function __invoke(PortfolioAlbum $album, array $paths): array
    {
        $order = (int) $album->images()->max('sort_order');
        $created = [];
        $errors = [];
        foreach (array_values($paths) as $path) {
            try {
                $converted = ImageConversions::store($path, 'items/'.$album->portfolio_item_id);
            } catch (InvalidArgumentException $e) {
                $errors[] = basename($path).' : '.$e->getMessage();

                continue;
            }
            $created[] = $album->images()->create([...$converted, 'sort_order' => ++$order]);
        }

        $item = $album->item;
        if ($item->cover_image_id === null && $created !== []) {
            $item->forceFill(['cover_image_id' => $created[0]->id])->save();
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['images' => implode(' ', $errors)]);
        }

        return $created;
    }
}
