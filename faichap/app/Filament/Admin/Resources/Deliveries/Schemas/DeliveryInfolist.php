<?php

namespace App\Filament\Admin\Resources\Deliveries\Schemas;

use App\Models\Delivery;
use App\Support\Fcfa;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['lg' => 3])->components([
            Group::make([
                Section::make('Course')->columns(3)->schema([
                    TextEntry::make('reference')->label('Identifiant')->weight('bold'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('service_type')->label('Service')->badge(),
                    TextEntry::make('source')->label('Canal')->badge(),
                    TextEntry::make('order.reference')->label('Commande')->placeholder('Course manuelle'),
                    TextEntry::make('creator.name')->label('Créée par')->placeholder('Site'),
                    TextEntry::make('cancel_reason')->label('Motif d’annulation')->color('danger')->columnSpanFull()
                        ->visible(fn (Delivery $d) => filled($d->cancel_reason)),
                    TextEntry::make('trackingLink.url')->label('Lien de suivi')->copyable()->columnSpanFull()->placeholder('—'),
                ]),
                Section::make('Course manuelle')->columns(2)->visible(fn (Delivery $d) => $d->isManual())->schema([
                    TextEntry::make('pickup_location')->label('Point de récupération'),
                    TextEntry::make('destination')->label('Destination'),
                    TextEntry::make('package_description')->label('Description')->columnSpanFull(),
                    TextEntry::make('price')->label('Prix de la course')->formatStateUsing(fn ($state) => Fcfa::format($state)),
                ]),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                Section::make('Livreur')->schema([
                    TextEntry::make('courier.user.name')->label('Livreur')->placeholder('Non affecté'),
                    TextEntry::make('courier_acceptance')->label('Réponse')->badge()->placeholder('—'),
                    TextEntry::make('amount_to_collect')->label('À encaisser')->formatStateUsing(fn ($state) => Fcfa::format($state)),
                ]),
                Section::make('Client')->schema([
                    TextEntry::make('customer_name')->label('Nom'),
                    TextEntry::make('customer_phone')->label('Téléphone'),
                ]),
            ])->columnSpan(['lg' => 1]),
        ]);
    }
}
