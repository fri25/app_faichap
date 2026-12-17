<?php

namespace App\Filament\Partenaire\Resources\Products\Pages;

use App\Filament\Partenaire\Resources\Products\ProductResource;
use Filament\Resources\Pages\EditRecord;

/** Pas de suppression côté partenaire : le catalogue est géré avec FaiChap. */
class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** Seuls les champs autorisés sont enregistrés, quoi qu'envoie le navigateur. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_intersect_key($data, array_flip(['status', 'unavailable_until', 'proposed_partner_price']));
    }
}
