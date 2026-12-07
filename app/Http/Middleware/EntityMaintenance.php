<?php

namespace App\Http\Middleware;

use App\Models\Entity;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 6: an entity's site, or some of its pages, closed for maintenance with the team's message (D057).
 * Staff signed in to the admin still see the site; the client space and the admin stay open.
 */
class EntityMaintenance
{
    public function __construct(private readonly CurrentEntity $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $entity = $this->entityOf($request);
        if ($entity === null || $request->user('staff') !== null) {
            return $next($request);
        }

        $settings = new EntitySettings($entity);
        $path = '/'.trim($request->path(), '/');
        $closedPages = array_filter((array) $settings->get('maintenance.pages', []), 'is_string');
        $closed = (bool) $settings->get('maintenance.enabled')
            || collect($closedPages)->contains(fn (string $page): bool => Str::is('/'.trim($page, '/'), $path));

        if (! $closed) {
            return $next($request);
        }

        return response()->view('public.maintenance', ['entity' => $entity, 'settings' => $settings], 503)->header('Retry-After', '3600');
    }

    /** The entity whose public page is asked for: an /{entity}/… route, or the portal home. */
    private function entityOf(Request $request): ?Entity
    {
        $route = $request->route();
        if ($route === null) {
            return null;
        }
        $slug = $route->parameter('entitySlug');
        if (is_string($slug)) {
            return Entity::query()->where('slug', $slug)->where('is_portal', false)->first();
        }

        return $route->getName() === 'portal' ? $this->current->fromRequest($request) : null;
    }
}
