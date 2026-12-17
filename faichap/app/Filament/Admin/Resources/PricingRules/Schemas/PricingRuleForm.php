<?php

namespace App\Filament\Admin\Resources\PricingRules\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PricingRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Règle de calcul des frais de livraison')
                ->description('frais = tarif de base + supplément × (points de retrait − 1) + supplément de zone [+ tarif au km]. Jamais multiplié par le nombre de restaurants.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nom')->required()->columnSpanFull(),
                    TextInput::make('base_fee')->label('Tarif de base')->suffix('FCFA')->required()->integer()->minValue(0),
                    TextInput::make('extra_pickup_fee')->label('Supplément par point de retrait additionnel')->suffix('FCFA')->required()->integer()->minValue(0),
                    TextInput::make('per_km_fee')->label('Tarif au kilomètre (facultatif)')->suffix('FCFA')->integer()->minValue(0),
                    TextInput::make('included_km')->label('Kilomètres inclus')->suffix('km')->integer()->minValue(0),
                    DateTimePicker::make('effective_from')->label('En vigueur à partir du')->default(now()),
                    Toggle::make('is_active')->label('Règle active')->helperText('Activer cette règle désactive les autres.')->inline(false),
                ]),
        ]);
    }
}
