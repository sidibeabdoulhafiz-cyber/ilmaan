<?php

namespace App\Http\Controllers;

use App\Actions\Portfolio\RecordPortfolioView;
use App\Models\Entity;
use App\Models\PortfolioItem;
use App\Models\PortfolioReaction;
use App\Models\User;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** CDC 10: public gallery and case studies, anonymous view counter, hearts from signed-in clients. */
class PortfolioController extends Controller
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function index(Request $request, string $entitySlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $filters = $request->validate([
            'type' => ['nullable', 'string', 'max:60'],
            'secteur' => ['nullable', 'string', 'max:80'],
        ]);
        $published = PortfolioItem::query()->published()->where('entity_id', $entity->id);

        return view('public.portfolio.index', [
            ...$this->shared($entity),
            'items' => (clone $published)->with('cover', 'entity')->withCount('reactions')
                ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('category', $type))
                ->when($filters['secteur'] ?? null, fn ($q, $sector) => $q->where('sector', $sector))
                ->get(),
            'categories' => (clone $published)->whereNotNull('category')->reorder('category')->distinct()->pluck('category'),
            'sectors' => (clone $published)->whereNotNull('sector')->reorder('sector')->distinct()->pluck('sector'),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $entitySlug, string $itemSlug): View
    {
        $entity = $this->current->fromRequest($request, $entitySlug);
        $item = PortfolioItem::query()->published()->where('entity_id', $entity->id)->where('slug', $itemSlug)
            ->with(['albums.images', 'cover', 'entity'])->withCount('reactions')->firstOrFail();
        /** @var User|null $user */
        $user = $request->user('web');

        return view('public.portfolio.show', [
            ...$this->shared($entity),
            'item' => $item,
            'hearted' => $user !== null && $item->reactions()->where('user_id', $user->id)->exists(),
            'related' => PortfolioItem::query()->published()->where('entity_id', $entity->id)->whereKeyNot($item->id)
                ->when($item->category, fn ($q, $category) => $q->orderByRaw('category = ? desc', [$category]))
                ->with('cover', 'entity')->withCount('reactions')->limit(3)->get(),
        ]);
    }

    /** Beacon sent by the page once displayed (robots rarely run scripts). */
    public function view(Request $request, PortfolioItem $item, RecordPortfolioView $record): Response
    {
        abort_unless($item->isPublished(), 404);
        if (! self::looksLikeRobot((string) $request->userAgent())) {
            $record($item, $request->session());
        }

        return response()->noContent();
    }

    public function react(Request $request, PortfolioItem $item): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('react', $item);

        $existing = PortfolioReaction::query()->where('portfolio_item_id', $item->id)->where('user_id', $user->id)->first();
        if ($existing !== null) {
            $existing->delete();
        } else {
            PortfolioReaction::query()->firstOrCreate(['portfolio_item_id' => $item->id, 'user_id' => $user->id]);
        }
        $state = ['hearted' => $existing === null, 'count' => $item->reactions()->count()];

        return $request->expectsJson() ? response()->json($state) : redirect()->to($item->publicUrl().'#coeur');
    }

    public static function looksLikeRobot(string $userAgent): bool
    {
        return $userAgent === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|curl|wget|python|httpclient/i', $userAgent) === 1;
    }

    /** @return array<string, mixed> */
    private function shared(Entity $entity): array
    {
        return [
            'entity' => $entity,
            'settings' => new EntitySettings($entity),
            'entities' => Entity::query()->publiclyListed()->get(),
            'portal' => $this->current->portal(),
        ];
    }
}
