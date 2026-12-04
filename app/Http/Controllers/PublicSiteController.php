<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function portal(Request $request): View
    {
        return $this->render($this->current->fromRequest($request));
    }

    public function entity(Request $request, string $entitySlug): View
    {
        return $this->render($this->current->fromRequest($request, $entitySlug));
    }

    private function render(Entity $entity): View
    {
        $view = $entity->status === EntityStatus::ComingSoon ? 'public.waitlist' : 'public.home';

        return view($view, [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
        ]);
    }
}
