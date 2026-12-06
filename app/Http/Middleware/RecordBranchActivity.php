<?php

namespace App\Http\Middleware;

use App\Models\Entity;
use App\Models\User;
use App\Models\UserActivity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 13: counts, for each signed-in client, the pages viewed on each entity (branch affinity).
 * Only successful page views of an entity's public pages count; visitors and the team are not tracked.
 */
class RecordBranchActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $slug = $request->route('entitySlug');
        $user = $request->user('web');
        if (! is_string($slug) || ! $request->isMethod('GET') || $response->getStatusCode() !== 200 || ! $user instanceof User) {
            return $response;
        }

        $entityId = Cache::remember('entity-ids-by-slug', 3600, fn (): array => Entity::query()->pluck('id', 'slug')->all())[$slug] ?? null;
        if ($entityId !== null && ! $user->isTeamMember()) {
            UserActivity::record($user->id, (int) $entityId);
        }

        return $response;
    }
}
