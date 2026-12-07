<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Models\Form;
use App\Models\Pack;
use App\Models\Page;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CDC 6: a page built from blocks; a signed link shows it to the team before publication. */
class PageController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function show(Request $request, string $entitySlug, string $pageSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $page = Page::query()->where('entity_id', $entity->id)->where('slug', $pageSlug)->firstOrFail();
        $isPreview = $request->hasValidSignature();
        // An entity « bientôt » shows only its waiting page (CDC 2.1); the team still previews its pages.
        abort_unless(($page->isLive() && $entity->status !== EntityStatus::ComingSoon) || $isPreview, 404);

        $blocks = $page->blockList();
        $types = array_column($blocks, 'type');
        $formIds = collect($blocks)->where('type', 'form')->pluck('data.form_id')->filter()->map(fn (mixed $id): int => (int) $id)->all();

        return view('public.page', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'page' => $page,
            'blocks' => $blocks,
            'isPreview' => $isPreview,
            'packs' => in_array('packs', $types, true) || $formIds !== []
                ? Pack::query()->published()->where('entity_id', $entity->id)->with('category', 'entity')->get() : collect(),
            'portfolioItems' => in_array('portfolio', $types, true)
                ? PortfolioItem::query()->published()->where('entity_id', $entity->id)->with('cover', 'entity')->withCount('reactions')->limit(9)->get() : collect(),
            'testimonials' => in_array('testimonials', $types, true)
                ? Testimonial::query()->shown()->where('entity_id', $entity->id)->limit(6)->get() : collect(),
            'forms' => Form::query()->active()->where('entity_id', $entity->id)->whereIn('id', $formIds)->with('fields')->get()->keyBy('id'),
        ]);
    }
}
