<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Support\EntitySettings;
use App\Support\ShareImage;
use Illuminate\Http\Response;

/** Q40: the generated share picture of a public entity (used while none is uploaded in the admin). */
class ShareImageController extends Controller
{
    public function __invoke(string $entitySlug): Response
    {
        $entity = Entity::query()->where('slug', $entitySlug)->where('status', '!=', EntityStatus::Hidden->value)->firstOrFail();

        return response(ShareImage::png($entity, new EntitySettings($entity)), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
