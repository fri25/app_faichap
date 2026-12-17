<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Le partenaire voit sa sous-commande, sans les coordonnées du client. */
class SubOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $fcfa = fn ($s) => number_format((int) $s, 0, ',', ' ').' F';

        return $schema->components([
            Section::make('Commande')->columns(4)->schema([
                TextEntry::make('order.reference')->label('Référence')->weight('bold'),
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('prep_minutes')->label('Préparation annoncée')->suffix(' min')->placeholder('—'),
                TextEntry::make('created_at')->label('Reçue à')->dateTime('d/m H:i'),
                TextEntry::make('refusal_reason')->label('Motif de refus')->visible(fn ($record) => filled($record->refusal_reason)),
            ]),
            Section::make('Produits')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->table([
                    TableColumn::make('Produit'), TableColumn::make('Qté'), TableColumn::make('Prix partenaire'), TableColumn::make('Instruction du client'),
                ])->schema([
                    TextEntry::make('product_name'),
                    TextEntry::make('quantity'),
                    TextEntry::make('partner_price')->formatStateUsing($fcfa),
                    TextEntry::make('note')->placeholder('—'),
                ]),
                TextEntry::make('subtotal_partner')->label('Montant dû par FaiChap')->formatStateUsing($fcfa)->weight('bold'),
            ]),
        ]);
    }
}
