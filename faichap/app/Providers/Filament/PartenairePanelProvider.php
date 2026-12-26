<?php

namespace App\Providers\Filament;

use App\Filament\Charte;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PartenairePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return Charte::apply($panel, 'Partenaire')
            ->id('partenaire')
            ->path('partenaire')
            ->login(Login::class)
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->renderHook(PanelsRenderHook::BODY_END, fn () => auth()->check() ? view('filament.partner-alerts') : '')
            ->discoverResources(in: app_path('Filament/Partenaire/Resources'), for: 'App\Filament\Partenaire\Resources')
            ->discoverPages(in: app_path('Filament/Partenaire/Pages'), for: 'App\Filament\Partenaire\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Partenaire/Widgets'), for: 'App\Filament\Partenaire\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
