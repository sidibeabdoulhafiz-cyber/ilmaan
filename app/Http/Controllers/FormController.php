<?php

namespace App\Http\Controllers;

use App\Actions\Forms\SubmitForm;
use App\Models\Entity;
use App\Models\Form;
use App\Models\Pack;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public forms defined in the admin (CDC 8.1). */
class FormController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request, ?string $entitySlug, string $formSlug): View
    {
        [$entity, $form] = $this->resolve($request, $entitySlug, $formSlug);

        return view('public.form', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'form' => $form->load('fields'),
            'packs' => Pack::query()->published()->where('entity_id', $entity->id)->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request, SubmitForm $submit, ?string $entitySlug, string $formSlug): RedirectResponse
    {
        [, $form] = $this->resolve($request, $entitySlug, $formSlug);
        $back = $request->url();

        // Honeypot: bots fill the hidden field; pretend success without storing anything.
        if (filled($request->input('website'))) {
            return redirect($back)->with('form_ok', true);
        }

        $submit($form, $request);

        return redirect($back)->with('form_ok', true);
    }

    public function showPortal(Request $request, string $formSlug): View
    {
        return $this->show($request, null, $formSlug);
    }

    public function storePortal(Request $request, SubmitForm $submit, string $formSlug): RedirectResponse
    {
        return $this->store($request, $submit, null, $formSlug);
    }

    /** @return array{0: Entity, 1: Form} */
    private function resolve(Request $request, ?string $entitySlug, string $formSlug): array
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $form = Form::query()->active()->where('entity_id', $entity->id)->where('slug', $formSlug)->firstOrFail();

        return [$entity, $form];
    }
}
