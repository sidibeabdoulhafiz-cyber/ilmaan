<?php

use App\Http\Middleware\EntityMaintenance;
use App\Http\Middleware\RecordBranchActivity;
use App\Http\Middleware\RedirectMovedPages;
use App\Http\Middleware\RememberPromoCode;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(RedirectMovedPages::class); // global: also catches addresses no route matches
        $middleware->web(append: [EntityMaintenance::class, RememberPromoCode::class, RecordBranchActivity::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->validateCsrfTokens(except: ['webhooks/*', 'portfolio/*/vue', 'annonces/*/signal']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
