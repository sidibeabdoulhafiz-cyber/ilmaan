<?php

namespace App\Http\Controllers;

use App\Models\BriefTemplate;
use App\Models\Entity;
use App\Models\Pack;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public entry of the smart brief: pick the service, then sign in to fill it (CDC 8.2). */
class BriefLandingController extends Controller
{
    public function __invoke(Request $request, CurrentEntity $current, string $entitySlug): View
    {
        $entity = $current->fromRequest($request, $entitySlug);
        $templates = BriefTemplate::query()->active()->where('entity_id', $entity->id)->get();
        abort_if($templates->isEmpty(), 404);

        $packSlug = $request->query('pack');
        $pack = is_string($packSlug) ? Pack::query()->published()->where('entity_id', $entity->id)->where('slug', $packSlug)->with('category.briefTemplates')->first() : null;

        // A pack only leads to the questionnaires of its category (a tournament pack never opens a logo brief).
        $linked = $pack?->category?->briefTemplates->pluck('id');
        $matching = $linked !== null ? $templates->whereIn('id', $linked)->values() : collect();
        if ($matching->isNotEmpty()) {
            $templates = $matching;
        }

        return view('public.brief', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $current->portal(),
            'templates' => $templates,
            'pack' => $pack,
        ]);
    }
}
