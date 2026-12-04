<?php

use App\Http\Controllers\Client\BillingController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\PaymentReturnController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'portal'])->name('portal');

Route::middleware('auth:web')->group(function () {
    Route::get('/espace', DashboardController::class)->name('client.dashboard');

    Route::controller(BillingController::class)->group(function () {
        Route::get('/espace/factures', 'index')->name('client.billing');
        Route::get('/espace/factures/{invoice}', 'invoice')->name('client.invoices.show');
        Route::post('/espace/factures/{invoice}/payer', 'pay')->middleware('throttle:10,1')->name('client.invoices.pay');
        Route::get('/espace/factures/{invoice}/recu', 'receipt')->name('client.invoices.receipt');
        Route::get('/espace/devis/{quote}', 'quote')->name('client.quotes.show');
        Route::post('/espace/devis/{quote}/accepter', 'accept')->middleware('throttle:10,1')->name('client.quotes.accept');
    });
    Route::get('/espace/paiements/{payment}/retour', PaymentReturnController::class)
        ->middleware('throttle:30,1')->name('client.payments.return');
});

// Provider notifications (CSRF excluded in bootstrap/app.php; signature verified on the raw body).
Route::post('/webhooks/paiement/{gateway}', PaymentWebhookController::class)
    ->middleware('throttle:120,1')
    ->where('gateway', '[a-z]+')
    ->name('payments.webhook');

// Sandbox checkout, refused in production by the controller.
Route::get('/paiement-test/{session}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
Route::post('/paiement-test/{session}', [FakeCheckoutController::class, 'complete'])->name('fake-checkout.complete');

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
