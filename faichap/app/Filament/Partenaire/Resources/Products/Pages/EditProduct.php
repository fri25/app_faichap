<?php

namespace App\Filament\Partenaire\Resources\Products\Pages;

use App\Filament\Actions\ShareCardAction;
use App\Filament\Partenaire\Resources\Products\ProductResource;
use Filament\Resources\Pages\EditRecord;

/** Pas de suppression côté partenaire : le catalogue est géré avec FaiChap. */
class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** Sur téléphone, le bouton du tableau est hors de l'écran : on le retrouve en haut de la fiche. */
    protected function getHeaderActions(): array
    {
        return [ShareCardAction::make()];
    }

    /** Seuls les champs autorisés sont enregistrés, quoi qu'envoie le navigateur. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_intersect_key($data, array_flip(['status', 'unavailable_until', 'proposed_partner_price']));
    }
}
