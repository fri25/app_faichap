<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/** Tableau de bord des deux espaces : le titre est dans le bandeau d'accueil (widget « Accueil »). */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        return '';
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
