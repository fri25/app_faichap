<?php

namespace App\Filament\Actions;

use App\Models\Product;
use Filament\Actions\Action;

/** Ouvre la carte de partage 9:16 d'un produit (à poster en statut WhatsApp, stories…). */
final class ShareCardAction
{
    public static function make(): Action
    {
        return Action::make('shareCard')
            ->label('Carte de partage')->icon('heroicon-o-photo')->color('gray')
            ->visible(fn (Product $record) => $record->status->value !== 'masque' && $record->partner?->status->value === 'actif')
            ->url(fn (Product $record) => route('product.card', [$record->partner, $record]).'?telecharger=1')
            ->openUrlInNewTab();
    }
}
