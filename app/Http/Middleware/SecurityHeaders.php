<?php

namespace App\Http\Middleware;

use App\Support\Announcements;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 6.2 and 15: hide technology hints, set browser security headers.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (function_exists('header_remove') && ! app()->runningInConsole()) {
            header_remove('X-Powered-By');
        }

        $headers = $response->headers;
        $headers->remove('X-Powered-By');
        $headers->remove('Server');
        $headers->set('X-Content-Type-Options', 'nosniff');
        // The announcement preview (signed link) is framed by the admin's own preview page; nothing else may be framed.
        $framable = Announcements::isPreview($request);
        $headers->set('X-Frame-Options', $framable ? 'SAMEORIGIN' : 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Content-Security-Policy', $this->csp($framable));

        if (! app()->isProduction()) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow'); // recette and local copies stay out of search results
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function csp(bool $framable = false): string
    {
        // Livewire and Alpine need inline scripts and eval; tightened with nonces in a later phase.
        $dev = app()->environment('local') ? ' http://localhost:5173 ws://localhost:5173 http://127.0.0.1:5173 ws://127.0.0.1:5173' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".$dev,
            "style-src 'self' 'unsafe-inline'".$dev,
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'".$dev,
            $framable ? "frame-ancestors 'self'" : "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'".$this->checkoutOrigins(),
            "object-src 'none'",
        ]);
    }

    /** The payment form redirects to the provider's hosted checkout: its origin must be allowed in form-action. */
    private function checkoutOrigins(): string
    {
        $origins = config('payments.default') === 'saspay' ? (array) config('payments.saspay.checkout_origins') : [];

        return collect($origins)->filter(fn (mixed $o): bool => is_string($o) && preg_match('#^https://[a-z0-9.-]+$#', $o) === 1)
            ->map(fn (string $o): string => ' '.$o)->implode('');
    }
}
