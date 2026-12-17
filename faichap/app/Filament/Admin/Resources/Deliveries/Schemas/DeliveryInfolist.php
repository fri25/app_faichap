<?php

namespace App\Filament\Admin\Resources\Deliveries\Schemas;

use App\Models\Delivery;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Course')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('reference')->label('Identifiant')->weight('bold'),
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('service_type')->label('Service')->badge(),
                TextEntry::make('source')->label('Canal')->badge(),
                TextEntry::make('order.reference')->label('Commande')->placeholder('Course manuelle'),
                TextEntry::make('creator.name')->label('Créée par')->placeholder('Site'),
            ]),
            Section::make('Livreur')->columnSpan(1)->schema([
                TextEntry::make('courier.user.name')->label('Livreur')->placeholder('Non affecté'),
                TextEntry::make('courier_acceptance')->label('Réponse')->badge()->placeholder('—'),
                TextEntry::make('amount_to_collect')->label('À encaisser')->formatStateUsing(fn ($s) => number_format((int) $s, 0, ',', ' ').' FCFA'),
            ]),
            Section::make('Course manuelle')->columnSpan(2)->columns(2)->visible(fn (Delivery $d) => $d->isManual())->schema([
                TextEntry::make('pickup_location')->label('Point de récupération'),
                TextEntry::make('destination')->label('Destination'),
                TextEntry::make('package_description')->label('Description')->columnSpanFull(),
                TextEntry::make('price')->label('Prix de la course')->formatStateUsing(fn ($s) => number_format((int) $s, 0, ',', ' ').' FCFA'),
            ]),
            Section::make('Client')->columnSpan(1)->schema([
                TextEntry::make('customer_name')->label('Nom'),
                TextEntry::make('customer_phone')->label('Téléphone'),
            ]),
            Section::make('Étapes')->columnSpanFull()->schema([
                RepeatableEntry::make('stops')->hiddenLabel()->table([
                    TableColumn::make('#'),
                    TableColumn::make('Type'),
                    TableColumn::make('Lieu'),
                    TableColumn::make('Statut'),
                    TableColumn::make('Fait à'),
                ])->schema([
                    TextEntry::make('sequence'),
                    TextEntry::make('type')->badge(),
                    TextEntry::make('address'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('completed_at')->dateTime('H:i')->placeholder('—'),
                ]),
            ]),
        ]);
    }
}
