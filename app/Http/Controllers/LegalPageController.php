<?php

namespace App\Http\Controllers;

use App\Enums\LegalPageKey;
use App\Models\Entity;
use App\Models\LegalPage;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CDC 6.1: group legal pages at fixed addresses (/mentions-legales…). On an entity's site the same text is shown
 * in that entity's layout, followed by the entity's own addition when there is one.
 */
class LegalPageController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function group(Request $request, string $legalSlug): View
    {
        return $this->render($this->current->fromRequest($request), $legalSlug);
    }

    public function entity(Request $request, string $entitySlug, string $legalSlug): View
    {
        return $this->render($this->current->fromRequest($request, $entitySlug), $legalSlug);
    }

    private function render(Entity $entity, string $legalSlug): View
    {
        $key = LegalPageKey::fromSlug($legalSlug);
        abort_if($key === null, 404);

        $groupPage = LegalPage::query()->forGroup()->where('key', $key->value)->first();
        $version = $groupPage?->currentVersion();
        $addition = $entity->is_portal ? null
            : LegalPage::query()->where('entity_id', $entity->id)->where('key', $key->value)->first()?->currentVersion();

        // Without an addition, the entity copy duplicates the group page: the group address is canonical.
        $canonical = $addition !== null ? LegalPage::urlFor($key, $entity) : LegalPage::urlFor($key);
        $settings = new EntitySettings($entity);

        return view('public.legal', [
            'entity' => $entity,
            'settings' => $settings,
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'key' => $key,
            'version' => $version,
            'addition' => $addition,
            'canonical' => $canonical,
            'description' => $groupPage?->seo_description,
            'updatedAt' => collect([$version?->published_at, $addition?->published_at])->filter()->max(),
            'contactEmail' => ((array) $settings->get('contacts', []))['email'] ?? null,
        ]);
    }
}
