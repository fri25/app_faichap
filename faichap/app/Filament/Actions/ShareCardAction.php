<?php

namespace App\Filament\Actions;

use App\Models\Product;
use App\Support\DishShare;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;

/** Partage d'un plat depuis l'espace partenaire ou l'admin : la carte 9:16 avec le lien pour commander. */
final class ShareCardAction
{
    public static function make(): Action
    {
        return Action::make('shareCard')
            ->label('Partager')->icon('heroicon-o-share')->color('gray')
            ->visible(fn (Product $record) => DishShare::possible($record))
            ->modalHeading(fn (Product $record) => 'Partager « '.$record->name.' »')
            ->modalDescription('La carte part avec le lien du plat : un clic, et le client arrive dessus pour commander.')
            ->modalWidth(Width::Large)
            ->modalContent(fn (Product $record) => view('filament.partage-plat', ['share' => DishShare::for($record), 'product' => $record]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fermer');
    }
}
