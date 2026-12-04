<?php

use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'portal'])->name('portal');

Route::middleware('auth:web')->group(function () {
    Route::get('/espace', DashboardController::class)->name('client.dashboard');
});

// Entity sites live on paths (/creative, /academy, /sawa); must stay last (CDC 2.1).
Route::post('/{entitySlug}/liste-attente', [WaitlistController::class, 'store'])
    ->middleware('throttle:5,1')
    ->where('entitySlug', '[a-z0-9-]+')
    ->name('waitlist.store');

Route::get('/{entitySlug}/packs/{packSlug}', [PublicSiteController::class, 'pack'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'packSlug' => '[a-z0-9-]+'])
    ->name('entity.pack');

Route::get('/{entitySlug}', [PublicSiteController::class, 'entity'])
    ->where('entitySlug', '[a-z0-9-]+')
    ->name('entity.home');
