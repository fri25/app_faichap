<?php

namespace App\Filament\Admin\Resources\DeliveryZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DeliveryZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Quartier')->required()->unique(ignoreRecord: true)->maxLength(255),
            TextInput::make('supplement')->label('Supplément de zone')->suffix('FCFA')->required()->integer()->minValue(0)->default(0),
            TextInput::make('sort')->label('Ordre d’affichage')->integer()->default(0),
            Toggle::make('is_active')->label('Zone desservie')->default(true),
        ]);
    }
}
