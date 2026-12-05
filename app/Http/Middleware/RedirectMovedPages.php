<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 5: when a public GET ends in "not found", look for a redirect from that old address.
 * Live pages are never shadowed: a redirect only applies where nothing else answers.
 */
class RedirectMovedPages
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethodSafe()) {
            return $response;
        }

        $redirect = Redirect::query()->where('from_path', Redirect::normalizePath($request->getPathInfo()))->first();
        if ($redirect === null) {
            return $response;
        }

        $redirect->increment('hits', 1, ['last_hit_at' => now()]);
        $target = str_starts_with($redirect->to_url, '/') ? url($redirect->to_url) : $redirect->to_url;

        return redirect()->to($target, in_array($redirect->status_code, [301, 302], true) ? $redirect->status_code : 301);
    }
}
