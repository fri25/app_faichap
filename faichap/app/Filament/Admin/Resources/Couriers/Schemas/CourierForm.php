<?php

namespace App\Filament\Admin\Resources\Couriers\Schemas;

use App\Support\Phone;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            // Compte utilisateur du livreur (connexion à l'espace livreur par téléphone + code).
            Section::make('Identité')->relationship('user')->schema([
                TextInput::make('name')->label('Nom')->required(),
                TextInput::make('phone')->label('Téléphone')->tel()->required()
                    ->unique('users', 'phone', ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state) => Phone::normalize($state)),
                Toggle::make('is_active')->label('Compte actif')->default(true),
            ]),
            Section::make('Activité')->schema([
                TextInput::make('vehicle')->label('Véhicule')->placeholder('Moto'),
                TextInput::make('plate_number')->label('Immatriculation'),
                Toggle::make('is_active')->label('Livreur actif')->default(true),
                Toggle::make('is_available')->label('Disponible en ce moment'),
            ]),
        ]);
    }
}
