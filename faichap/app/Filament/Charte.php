<?php

namespace App\Filament;

use App\Filament\Pages\Auth\EditPassword;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Vite;

/**
 * Habillage FaiChap commun aux espaces restaurant et admin : couleurs, police, logo, connexion.
 * Le reste du style est dans resources/css/filament/theme.css.
 */
final class Charte
{
    /**
     * Nuances écrites à la main : Filament éclaircirait les couleurs de la marque s'il les calculait.
     * 600 (bouton) et 500 (survol) doivent rester assez foncés pour un texte blanc (contraste 4,5),
     * sinon Filament passe à un fond pâle avec un texte sombre.
     */
    private const COLORS = [
        'primary' => [50 => '#f1f1fb', 100 => '#e2e2f7', 200 => '#c9c9f0', 300 => '#a3a3e6', 400 => '#8585e0', 500 => '#4343c4', 600 => '#2121a3', 700 => '#1c1c8e', 800 => '#17177a', 900 => '#131360', 950 => '#0c0c4a'],
        'danger' => [50 => '#fdf2f2', 100 => '#fbe6e7', 200 => '#f6c7c9', 300 => '#ee9b9e', 400 => '#e97a7e', 500 => '#d53a40', 600 => '#c3161c', 700 => '#a21217', 800 => '#8f0f14', 900 => '#6f0e12', 950 => '#430507'],
        'warning' => [50 => '#fff6ea', 100 => '#ffe9cc', 200 => '#ffd199', 300 => '#ffb257', 400 => '#f28a1f', 500 => '#b85c05', 600 => '#ad5604', 700 => '#984a06', 800 => '#7b3c0b', 900 => '#66320c', 950 => '#3a1903'],
        'success' => [50 => '#eefaf3', 100 => '#d8f1e2', 200 => '#b2e3c7', 300 => '#7fcea1', 400 => '#47b276', 500 => '#1d8549', 600 => '#187a41', 700 => '#17693a', 800 => '#155431', 900 => '#12452a', 950 => '#062716'],
        'info' => [50 => '#eff7fe', 100 => '#dcedfc', 200 => '#b9dbf9', 300 => '#86c0f3', 400 => '#4d9fe8', 500 => '#2583d3', 600 => '#1769b3', 700 => '#145691', 800 => '#144978', 900 => '#153e64', 950 => '#0e2741'],
        'gray' => [50 => '#f6f6fb', 100 => '#eeeef6', 200 => '#e3e3ee', 300 => '#cfcfe0', 400 => '#9b9cb3', 500 => '#6b6c85', 600 => '#565770', 700 => '#43445a', 800 => '#2b2c42', 900 => '#1c1c33', 950 => '#14142b'],
    ];

    public static function apply(Panel $panel, string $space): Panel
    {
        return $panel
            ->colors(self::COLORS)
            ->profile(EditPassword::class, isSimple: false)
            ->viteTheme('resources/css/filament/theme.css')
            ->font('Epilogue', provider: LocalFontProvider::class) // police servie par le site, comme côté client
            ->defaultThemeMode(ThemeMode::Light)
            ->brandName('FaiChap — '.$space)
            ->brandLogo(fn () => view('filament.logo', ['space' => $space]))
            ->favicon('/icons/icon-192.png')
            ->sidebarWidth('16rem')
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => app(Vite::class)->fonts())
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.connexion-decor'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => app(Vite::class)('resources/js/partage.js')); // fenêtre « Partager » des plats
    }
}
