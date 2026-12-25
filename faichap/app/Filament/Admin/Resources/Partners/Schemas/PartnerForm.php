<?php

namespace App\Filament\Admin\Resources\Partners\Schemas;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Filament\Forms\ImageUploads;
use App\Filament\Forms\OpeningHours;
use App\Support\Phone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Vitrine')->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->label('Nom commercial')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                TextInput::make('slug')->label('Adresse de la vitrine')->prefix('faichap.bj/')->required()->unique(ignoreRecord: true),
                Select::make('type')->label('Type')->options(PartnerType::class)->required()->default(PartnerType::Restaurant)
                    ->helperText('Couleur du stand sur le site — restaurant : rouge, pâtisserie : bleu, boissons : orange, commerce : vert.'),
                TextInput::make('category')->label('Catégorie d’activité')->placeholder('Ex. Chawarma & grillades'),
                Textarea::make('description')->label('Présentation')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Statut')->columnSpan(1)->schema([
                Select::make('status')->label('Adhésion')->options(PartnerStatus::class)->required()->default(PartnerStatus::EnValidation),
                Toggle::make('is_open')->label('Ouvert (sinon fermeture temporaire)')->default(true),
                TextInput::make('default_prep_minutes')->label('Temps de préparation par défaut')->suffix('min')->integer()->minValue(0)->default(20),
            ]),
            Section::make('Localisation')->columnSpan(2)->columns(2)->schema([
                Select::make('delivery_zone_id')->label('Quartier')->relationship('zone', 'name')->preload(),
                TextInput::make('landmark')->label('Repère'),
                TextInput::make('address')->label('Adresse')->columnSpanFull(),
                TextInput::make('latitude')->numeric(),
                TextInput::make('longitude')->numeric(),
            ]),
            Section::make('Contact privé')->description('Visible par FaiChap uniquement : jamais affiché aux clients.')->columnSpan(1)->schema([
                TextInput::make('contact_name')->label('Nom du gérant'),
                TextInput::make('private_phone')->label('Téléphone')->tel()
                    ->dehydrateStateUsing(fn (?string $state) => $state ? Phone::normalize($state) : null),
                TextInput::make('private_email')->label('Email')->email(),
            ]),
            Section::make('Images de la vitrine')->columnSpanFull()->columns(3)->schema([
                ImageUploads::partnerLogo(),
                ImageUploads::partnerCover()->columnSpan(2),
            ]),
            OpeningHours::section()->columnSpanFull()->collapsed(),
        ]);
    }
}
