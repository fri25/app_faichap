<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Support\Phone;
use App\Support\Roles;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Compte')->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required(),
                TextInput::make('phone')->label('Téléphone')->tel()->required()
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state) => Phone::normalize($state)),
                TextInput::make('email')->label('Email')->email()->unique(ignoreRecord: true),
                TextInput::make('password')->label('Mot de passe')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->rule(Password::default())
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => '8 caractères au moins, avec des lettres et des chiffres.'.($operation === 'edit' ? ' Laisser vide pour ne pas changer.' : '')),
                Toggle::make('is_active')->label('Compte actif')->default(true)->inline(false),
            ]),
            Section::make('Profil d’accès')->columns(2)->schema([
                Select::make('roles')->label('Profil')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => Roles::LABELS[$record->name] ?? $record->name)
                    ->preload()->required()->live()
                    ->dehydrated(false), // enregistré par la relation : ce n'est pas une colonne de la table users
                Select::make('partner_id')->label('Partenaire rattaché')
                    ->relationship('partner', 'name')->searchable()->preload()
                    ->visible(fn (Get $get) => in_array(
                        Role::where('name', Roles::PARTENAIRE)->value('id'),
                        (array) $get('roles'),
                    )),
            ]),
        ]);
    }
}
