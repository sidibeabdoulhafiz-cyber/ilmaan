<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Models\Space;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CDC 9.4: the public page of a space, with the dates already taken and the booking button. */
class SpaceController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request, string $entitySlug, string $spaceSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        abort_unless($entity->status === EntityStatus::Active, 404);
        $space = Space::query()->published()->where('entity_id', $entity->id)->where('slug', $spaceSlug)->with(['entity', 'images' => fn ($q) => $q->whereNotNull('alt')->where('alt', '!=', '')])->firstOrFail();

        return view('public.space', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'space' => $space,
            'taken' => $space->takenPeriods(),
        ]);
    }
}
