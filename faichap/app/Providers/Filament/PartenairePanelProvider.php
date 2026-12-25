<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PartenairePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('partenaire')
            ->path('partenaire')
            ->login(Login::class)
            ->brandName('FaiChap — Espace partenaire')
            ->colors([
                'primary' => Color::hex('#2121a3'),
                'danger' => Color::hex('#c3161c'),
                'warning' => Color::hex('#d9730d'),
                'success' => Color::hex('#1c8a4c'),
            ])
            ->font('Epilogue')
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.partner-alerts'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => app(Vite::class)('resources/js/partage.js')) // fenêtre « Partager » des plats
            ->discoverResources(in: app_path('Filament/Partenaire/Resources'), for: 'App\Filament\Partenaire\Resources')
            ->discoverPages(in: app_path('Filament/Partenaire/Pages'), for: 'App\Filament\Partenaire\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Partenaire/Widgets'), for: 'App\Filament\Partenaire\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
