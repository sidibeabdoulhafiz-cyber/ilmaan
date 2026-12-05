<?php

namespace App\Http\Middleware;

use App\Models\Coupon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 11.1: a link ending in ?promo=CODE keeps the code for the visit;
 * it is then added to the client's next quote awaiting an answer.
 */
class RememberPromoCode
{
    public const SESSION_KEY = 'promo_code';

    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->query('promo');
        if ($request->isMethod('GET') && is_string($code) && preg_match('/^[A-Za-z0-9_-]{2,30}$/', $code) === 1) {
            $request->session()->put(self::SESSION_KEY, Coupon::normalize($code));
        }

        return $next($request);
    }
}
