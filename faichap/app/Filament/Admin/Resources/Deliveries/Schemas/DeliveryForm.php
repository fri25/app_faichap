<?php

namespace App\Filament\Admin\Resources\Deliveries\Schemas;

use App\Enums\OrderSource;
use App\Enums\ServiceType;
use App\Filament\Actions\DeliveryActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Création d'une course manuelle (demande reçue par téléphone ou WhatsApp). */
class DeliveryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Demande')->schema([
                Select::make('source')->label('Canal d’origine')->required()->default(OrderSource::Telephone)
                    ->options([OrderSource::Telephone->value => OrderSource::Telephone->getLabel(), OrderSource::Whatsapp->value => OrderSource::Whatsapp->getLabel()]),
                Select::make('service_type')->label('Type de service')->options(ServiceType::class)->required()->default(ServiceType::Colis),
                TextInput::make('customer_name')->label('Nom du client')->required(),
                TextInput::make('customer_phone')->label('Téléphone du client')->tel()->required(),
            ]),
            Section::make('Trajet')->schema([
                TextInput::make('pickup_location')->label('Point de récupération')->required(),
                TextInput::make('destination')->label('Destination')->required(),
                Textarea::make('package_description')->label('Description du colis ou du produit')->rows(2),
            ]),
            Section::make('Prix et livreur')->columnSpanFull()->columns(3)->schema([
                TextInput::make('price')->label('Prix de la course')->suffix('FCFA')->integer()->minValue(0)->required(),
                TextInput::make('amount_to_collect')->label('Montant à encaisser par le livreur')->suffix('FCFA')->integer()->minValue(0)
                    ->helperText('Vide = le prix de la course. 0 si le client a déjà payé.'),
                Select::make('courier_id')->label('Livreur (facultatif)')->options(fn () => DeliveryActions::courierOptions())->searchable(),
            ]),
        ]);
    }
}
