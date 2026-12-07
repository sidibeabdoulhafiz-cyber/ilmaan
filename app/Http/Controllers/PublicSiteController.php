<?php

namespace App\Http\Controllers;

use App\Enums\EntityStatus;
use App\Models\Course;
use App\Models\DigitalProduct;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\PortfolioItem;
use App\Models\Post;
use App\Models\Space;
use App\Models\Testimonial;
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
            'packs' => Pack::query()->published()->where('entity_id', $entity->id)->with('category', 'entity')->get(),
            'courses' => Course::query()->published()->where('entity_id', $entity->id)->with(['entity', 'upcomingSessions.course'])->get(),
            'products' => DigitalProduct::query()->published()->where('entity_id', $entity->id)->with('entity')->get(),
            'portfolioItems' => PortfolioItem::query()->published()->where('entity_id', $entity->id)
                ->with('cover', 'entity')->withCount('reactions')->limit(6)->get(),
            'spaces' => Space::query()->published()->where('entity_id', $entity->id)->with('entity')->get(),
            'posts' => Post::query()->published()->where('entity_id', $entity->id)->with('entity')->limit(3)->get(),
            'testimonials' => Testimonial::query()->shown()->where('entity_id', $entity->id)->limit(6)->get(),
        ]);
    }

    public function pack(Request $request, string $entitySlug, string $packSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $pack = Pack::query()->published()->where('entity_id', $entity->id)->where('slug', $packSlug)->with('options', 'category')->firstOrFail();

        return view('public.pack', [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
            'pack' => $pack,
        ]);
    }
}
