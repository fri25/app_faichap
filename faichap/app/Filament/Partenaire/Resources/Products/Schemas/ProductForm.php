<?php

namespace App\Filament\Partenaire\Resources\Products\Schemas;

use App\Enums\ProductStatus;
use App\Filament\Forms\ImageUploads;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Le partenaire modifie uniquement les informations autorisées :
 * disponibilité et proposition de prix partenaire. Le prix public est fixé par FaiChap.
 */
class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Photo')->columnSpanFull()->schema([ImageUploads::productPhoto()]),
            Section::make('Disponibilité')->schema([
                Select::make('status')->label('Statut')->options(ProductStatus::class)->required()->live()
                    ->helperText('Seuls les produits « Disponible » sont visibles et commandables.'),
                DateTimePicker::make('unavailable_until')->label('Indisponible jusqu’au (facultatif)')
                    ->visible(fn (Get $get) => in_array($get('status'), [ProductStatus::Indisponible, 'indisponible'], true)),
            ]),
            Section::make('Prix')->schema([
                Placeholder::make('current')->label('Prix actuels')
                    ->content(fn ($record) => sprintf('Votre prix partenaire : %s F — prix public FaiChap : %s F',
                        number_format($record->partner_price, 0, ',', ' '), number_format($record->public_price, 0, ',', ' '))),
                TextInput::make('proposed_partner_price')->label('Proposer un nouveau prix partenaire')->suffix('FCFA')
                    ->integer()->minValue(0)
                    ->helperText('FaiChap est informé et valide le nouveau prix.'),
            ]),
        ]);
    }
}
