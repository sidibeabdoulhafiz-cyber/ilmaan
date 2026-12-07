<?php

use App\Enums\LegalPageKey;
use App\Http\Controllers\Admin\AnnouncementPreviewController;
use App\Http\Controllers\Admin\FormFileController;
use App\Http\Controllers\Admin\PaymentProofFileController;
use App\Http\Controllers\AnnouncementSignalController;
use App\Http\Controllers\BriefLandingController;
use App\Http\Controllers\Client\AcademyController;
use App\Http\Controllers\Client\BillingController;
use App\Http\Controllers\Client\BookingController;
use App\Http\Controllers\Client\BriefController;
use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\EmailVerificationController;
use App\Http\Controllers\Client\FavoriteController;
use App\Http\Controllers\Client\PartnerController;
use App\Http\Controllers\Client\PaymentReturnController;
use App\Http\Controllers\Client\PreferencesController;
use App\Http\Controllers\Client\ProductController as ClientProductController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ProjectController;
use App\Http\Controllers\Client\PushSubscriptionController;
use App\Http\Controllers\Client\ReferralController as ClientReferralController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EmailTrackingController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProjectValidationController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReferralLinkController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShareImageController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'portal'])->name('portal');

Route::middleware('auth:web')->controller(EmailVerificationController::class)->group(function () {
    Route::get('/espace/confirmation', 'show')->name('verification.notice');
    Route::post('/espace/confirmation', 'verify')->middleware('throttle:10,1')->name('verification.check');
    Route::post('/espace/confirmation/renvoyer', 'resend')->middleware('throttle:6,1')->name('verification.resend');
});

// CDC 13: the client space opens once the email is confirmed by its code.
Route::middleware(['auth:web', 'verified'])->group(function () {
    Route::get('/espace', DashboardController::class)->name('client.dashboard');

    Route::controller(BillingController::class)->group(function () {
        Route::get('/espace/factures', 'index')->name('client.billing');
        Route::get('/espace/factures/{invoice}', 'invoice')->name('client.invoices.show');
        Route::post('/espace/factures/{invoice}/payer', 'pay')->middleware('throttle:10,1')->name('client.invoices.pay');
        Route::post('/espace/factures/{invoice}/credit', 'useCredit')->middleware('throttle:10,1')->name('client.invoices.credit');
        Route::post('/espace/factures/{invoice}/transfert', 'submitProof')->middleware('throttle:5,1')->name('client.invoices.proof');
        Route::get('/espace/factures/{invoice}/recu', 'receipt')->name('client.invoices.receipt');
        Route::get('/espace/devis/{quote}', 'quote')->name('client.quotes.show');
        Route::post('/espace/devis/{quote}/accepter', 'accept')->middleware('throttle:10,1')->name('client.quotes.accept');
        Route::post('/espace/devis/{quote}/code', 'applyCoupon')->middleware('throttle:10,1')->name('client.quotes.coupon');
        Route::delete('/espace/devis/{quote}/code', 'removeCoupon')->name('client.quotes.coupon.remove');
    });
    Route::controller(BriefController::class)->group(function () {
        Route::get('/espace/briefs', 'index')->name('client.briefs');
        Route::get('/espace/briefs/nouveau', 'start')->middleware('throttle:20,1')->name('client.briefs.start');
        Route::get('/espace/briefs/{brief}', 'show')->name('client.briefs.show');
        Route::get('/espace/briefs/{brief}/synthese', 'pdf')->name('client.briefs.pdf');
        Route::delete('/espace/briefs/{brief}', 'destroy')->name('client.briefs.destroy');
    });
    Route::controller(ProjectController::class)->group(function () {
        Route::get('/espace/projets', 'index')->name('client.projects');
        Route::get('/espace/projets/{project}', 'show')->name('client.projects.show');
        Route::post('/espace/projets/{project}/etapes/{stage}/avis', 'decide')->middleware('throttle:10,1')->name('client.projects.decide');
        Route::post('/espace/projets/{project}/messages', 'comment')->middleware('throttle:10,1')->name('client.projects.comment');
        Route::get('/espace/projets/{project}/etapes/{stage}/apercu', 'preview')->name('client.projects.preview');
        Route::get('/espace/projets/{project}/livraison', 'download')->middleware('throttle:20,1')->name('client.projects.download');
    });
    Route::get('/espace/favoris', FavoriteController::class)->name('client.favorites');
    Route::get('/espace/parrainage', [ClientReferralController::class, 'show'])->name('client.referrals');
    Route::post('/espace/parrainage/anniversaire', [ClientReferralController::class, 'birthday'])->middleware('throttle:10,1')->name('client.birthday');
    // CDC 4 and 15: profile, password, copy of the data, deletion request (D060).
    Route::get('/espace/profil', [ProfileController::class, 'show'])->name('client.profile');
    Route::put('/espace/profil', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('client.profile.update');
    Route::put('/espace/profil/mot-de-passe', [ProfileController::class, 'password'])->middleware('throttle:5,1')->name('client.profile.password');
    Route::get('/espace/profil/donnees', [ProfileController::class, 'export'])->middleware('throttle:5,1')->name('client.profile.export');
    Route::post('/espace/profil/suppression', [ProfileController::class, 'requestDeletion'])->middleware('throttle:3,1')->name('client.profile.deletion');
    Route::get('/espace/preferences', [PreferencesController::class, 'show'])->name('client.preferences');
    Route::put('/espace/preferences', [PreferencesController::class, 'update'])->middleware('throttle:10,1')->name('client.preferences.update');
    Route::post('/espace/notifications', [PushSubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('client.push.store');
    Route::delete('/espace/notifications', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:10,1')->name('client.push.destroy');
    Route::get('/espace/partenaire', [PartnerController::class, 'show'])->name('client.partner');
    Route::post('/espace/partenaire', [PartnerController::class, 'apply'])->middleware('throttle:5,1')->name('client.partner.apply');
    Route::controller(ClientProductController::class)->group(function () {
        Route::get('/espace/produits', 'index')->name('client.products');
        Route::post('/espace/produits/code', 'redeem')->middleware('throttle:10,1')->name('client.products.redeem');
        Route::get('/espace/produits/{product}/achat', 'create')->name('client.products.buy');
        Route::post('/espace/produits/{product}/achat', 'store')->middleware('throttle:10,1')->name('client.products.buy.store');
        Route::get('/espace/produits/licences/{license}/telecharger', 'download')->middleware('throttle:20,1')->name('client.products.download');
        Route::get('/espace/produits/licences/{license}/fichier', 'file')->middleware(['signed', 'throttle:20,1'])->name('client.products.file');
    });
    Route::controller(BookingController::class)->group(function () {
        Route::get('/espace/reservations', 'index')->name('client.bookings');
        Route::get('/espace/reservations/{space}/demande', 'create')->name('client.bookings.create');
        Route::post('/espace/reservations/{space}/demande', 'store')->middleware('throttle:10,1')->name('client.bookings.store');
        Route::post('/espace/reservations/{booking}/annuler', 'cancel')->middleware('throttle:10,1')->name('client.bookings.cancel');
    });
    Route::controller(AcademyController::class)->group(function () {
        Route::get('/espace/formations', 'index')->name('client.academy');
        Route::get('/espace/formations/sessions/{session}/inscription', 'create')->name('client.academy.enroll');
        Route::post('/espace/formations/sessions/{session}/inscription', 'store')->middleware('throttle:10,1')->name('client.academy.enroll.store');
        Route::post('/espace/formations/{enrollment}/avis', 'evaluate')->middleware('throttle:10,1')->name('client.academy.evaluate');
        Route::get('/espace/formations/{enrollment}/supports/{index}', 'material')->whereNumber('index')->name('client.academy.material');
        Route::get('/espace/formations/{enrollment}/certificat', 'certificate')->middleware('throttle:20,1')->name('client.academy.certificate');
    });
    Route::post('/portfolio/{item}/coeur', [PortfolioController::class, 'react'])->middleware('throttle:30,1')->name('portfolio.react');
    Route::get('/espace/paiements/{payment}/retour', PaymentReturnController::class)
        ->middleware('throttle:30,1')->name('client.payments.return');
});

Route::get('/admin/annonces/{announcement}/apercu', AnnouncementPreviewController::class)
    ->middleware('auth:staff')->name('admin.announcements.preview');
Route::get('/admin/demandes/{submission}/fichier/{field}', FormFileController::class)
    ->middleware('auth:staff')->where('field', '[a-z0-9_]+')->name('admin.form-files');
Route::get('/admin/justificatifs/{proof}/capture', PaymentProofFileController::class)
    ->middleware('auth:staff')->name('admin.payment-proofs.file');

// Provider notifications (CSRF excluded in bootstrap/app.php; signature verified on the raw body).
Route::post('/webhooks/paiement/{gateway}', PaymentWebhookController::class)
    ->middleware('throttle:120,1')
    ->where('gateway', '[a-z]+')
    ->name('payments.webhook');

// Sandbox checkout, refused in production by the controller.
// CDC 9.2: signed, time-limited validation link (no sign-in).
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/validation/{stage}', [ProjectValidationController::class, 'show'])->name('validation.show');
    Route::post('/validation/{stage}', [ProjectValidationController::class, 'decide'])->middleware('throttle:10,1')->name('validation.decide');
    Route::get('/validation/{stage}/apercu', [ProjectValidationController::class, 'preview'])->name('validation.preview');
});

// CDC 10 view counter: a beacon from the page (no CSRF token on a beacon; counting is harmless and rate-limited).
// CDC 18 A/B tests: views and clicks of the announcements, same rules as the portfolio counter.
Route::post('/annonces/{announcement}/signal', AnnouncementSignalController::class)->middleware('throttle:60,1')->name('announcements.signal');
Route::post('/portfolio/{item}/vue', [PortfolioController::class, 'view'])->middleware('throttle:60,1')->name('portfolio.view');

Route::get('/paiement-test/{session}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
Route::post('/paiement-test/{session}', [FakeCheckoutController::class, 'complete'])->name('fake-checkout.complete');

// CDC 11.2: the referral link counts the visit, keeps the code until sign-up, then opens the sign-up page.
Route::get('/parrainage/{code}', ReferralLinkController::class)->where('code', '[A-Za-z0-9-]{3,20}')
    ->middleware('throttle:30,1')->name('referral.visit');

// CDC 13.1: campaign email tracking and unsubscribe (the token is the secret; clicks are signed).
Route::get('/e/o/{token}.gif', [EmailTrackingController::class, 'open'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:120,1')->name('email.open');
Route::get('/e/c/{token}', [EmailTrackingController::class, 'click'])->where('token', '[A-Za-z0-9]{40}')->middleware(['signed', 'throttle:60,1'])->name('email.click');
Route::get('/desinscription/{token}', [EmailTrackingController::class, 'unsubscribeForm'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('email.unsubscribe');
Route::post('/desinscription/{token}', [EmailTrackingController::class, 'unsubscribe'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('email.unsubscribe.confirm');

// CDC 5: robots.txt and sitemaps (an index, then one sitemap per entity).
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'index'])->name('sitemap');
Route::get('/sitemaps/{entitySlug}.xml', [SeoController::class, 'entity'])->where('entitySlug', '[a-z0-9-]+')->name('sitemap.entity');

// D063: user guides, readable and downloadable; the team guide needs a team sign-in.
Route::get('/guide-utilisation', [GuideController::class, 'show'])->name('guide.show');
Route::get('/guide-utilisation/pdf', [GuideController::class, 'clientPdf'])->middleware('throttle:10,1')->name('guide.pdf');
Route::get('/admin/guide/pdf', [GuideController::class, 'adminPdf'])->middleware(['auth:staff', 'throttle:10,1'])->name('admin.guide.pdf');

// CDC 6.1: legal pages at fixed addresses, also reachable inside each entity's site.
Route::get('/apercu/legal/{version}', [LegalPageController::class, 'preview'])->middleware(['signed', 'throttle:30,1'])->name('legal.preview');
Route::get('/{legalSlug}', [LegalPageController::class, 'group'])->where('legalSlug', LegalPageKey::slugPattern())->name('legal.show');

// Entity sites live on paths (/creative, /academy, /sawa); must stay last (CDC 2.1).
Route::post('/{entitySlug}/liste-attente', [WaitlistController::class, 'store'])
    ->middleware('throttle:5,1')
    ->where('entitySlug', '[a-z0-9-]+')
    ->name('waitlist.store');

Route::get('/formulaires/{formSlug}', [FormController::class, 'showPortal'])->where('formSlug', '[a-z0-9-]+')->name('forms.portal.show');
Route::post('/formulaires/{formSlug}', [FormController::class, 'storePortal'])->middleware('throttle:5,1')
    ->where('formSlug', '[a-z0-9-]+')->name('forms.portal.store');
// Installable app (CDC 7, 13.2): manifest, icons and the page shown offline.
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/icones/{size}.png', [PwaController::class, 'icon'])->whereNumber('size')->middleware('throttle:60,1')->name('pwa.icon');
Route::get('/hors-ligne', [PwaController::class, 'offline'])->name('pwa.offline');
// Generated share picture (Q40), before the entity routes so "/partage/..." is never read as an entity page.
Route::get('/partage/{entitySlug}.png', ShareImageController::class)->where('entitySlug', '[a-z0-9-]+')
    ->middleware('throttle:60,1')->name('share-image');

Route::get('/{entitySlug}/formulaires/{formSlug}', [FormController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'formSlug' => '[a-z0-9-]+'])
    ->name('forms.show');
Route::post('/{entitySlug}/formulaires/{formSlug}', [FormController::class, 'store'])
    ->middleware('throttle:5,1')
    ->where(['entitySlug' => '[a-z0-9-]+', 'formSlug' => '[a-z0-9-]+'])
    ->name('forms.store');

Route::get('/{entitySlug}/{legalSlug}', [LegalPageController::class, 'entity'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'legalSlug' => LegalPageKey::slugPattern()])->name('legal.entity');
Route::get('/{entitySlug}/portfolio', [PortfolioController::class, 'index'])->where('entitySlug', '[a-z0-9-]+')->name('portfolio.index');
Route::get('/{entitySlug}/portfolio/{itemSlug}', [PortfolioController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'itemSlug' => '[a-z0-9-]+'])->name('portfolio.show');
Route::get('/{entitySlug}/brief', BriefLandingController::class)->where('entitySlug', '[a-z0-9-]+')->name('brief.landing');

// CDC 9.3: anyone may check a certificate from its QR code.
Route::get('/certificats/{code}', [CourseController::class, 'verify'])->where('code', '[A-Za-z0-9]{12}')
    ->middleware('throttle:30,1')->name('certificates.verify');

Route::get('/{entitySlug}/produits/{productSlug}', [ProductController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'productSlug' => '[a-z0-9-]+'])
    ->name('products.show');

Route::get('/{entitySlug}/formations/{courseSlug}', [CourseController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'courseSlug' => '[a-z0-9-]+'])
    ->name('courses.show');

// CDC 5: the « Conseils » blog of each entity.
Route::get('/{entitySlug}/conseils', [PostController::class, 'index'])->where('entitySlug', '[a-z0-9-]+')->name('posts.index');
Route::get('/{entitySlug}/conseils/{postSlug}', [PostController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'postSlug' => '[a-z0-9-]+'])
    ->name('posts.show');

// CDC 9.4: a Sawa space or service with its calendar.
Route::get('/{entitySlug}/espaces/{spaceSlug}', [SpaceController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'spaceSlug' => '[a-z0-9-]+'])
    ->name('spaces.show');

Route::get('/{entitySlug}/packs/{packSlug}', [PublicSiteController::class, 'pack'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'packSlug' => '[a-z0-9-]+'])
    ->name('entity.pack');

// CDC 6: pages built from blocks in the admin; every other entity address is matched above (D056).
Route::get('/{entitySlug}/{pageSlug}', [PageController::class, 'show'])
    ->where(['entitySlug' => '[a-z0-9-]+', 'pageSlug' => '[a-z0-9-]+'])
    ->name('pages.show');

Route::get('/{entitySlug}', [PublicSiteController::class, 'entity'])
    ->where('entitySlug', '[a-z0-9-]+')
    ->name('entity.home');
