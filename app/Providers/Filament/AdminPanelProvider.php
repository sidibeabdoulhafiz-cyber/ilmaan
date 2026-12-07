<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BranchOverview;
use App\Filament\Widgets\LatestFeedback;
use App\Filament\Widgets\SatisfactionOverview;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('staff') // D004: separate session from the client space
            ->login()
            ->passwordReset()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: app()->isProduction() || (bool) config('auth.staff_mfa_required')) // CDC 15: TOTP mandatory for the team in production; optional on a local machine
            ->brandName('ILMAAN')
            ->colors(['primary' => Color::hex('#1d5eb8')])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->widgets([BranchOverview::class, SatisfactionOverview::class, LatestFeedback::class])
            // Daily work first; set-up menus come after, folded away.
            ->navigationGroups([
                NavigationGroup::make('Demandes'),
                NavigationGroup::make('Projets'),
                NavigationGroup::make('Facturation'),
                NavigationGroup::make('Parrainage')->collapsed(),
                NavigationGroup::make('Communication')->collapsed(),
                NavigationGroup::make('Contenus')->collapsed(),
                NavigationGroup::make('Creative')->collapsed(),
                NavigationGroup::make('Academy')->collapsed(),
                NavigationGroup::make('Sawa')->collapsed(),
                NavigationGroup::make('Groupe')->collapsed(),
                NavigationGroup::make('Accès')->collapsed(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
