<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/** Le partenaire voit sa sous-commande, sans les coordonnées du client. */
class SubOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['lg' => 3])->components([
            Section::make('Produits')->columnSpan(['lg' => 2])->schema([View::make('filament.partenaire.detail')]),
            Section::make('Suivi')->columnSpan(['lg' => 1])->columns(['default' => 2, 'lg' => 1])->schema([
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('order.cancelled_at')->label('Annulée par FaiChap')->dateTime('d/m à H:i')->color('danger')
                    ->visible(fn ($record) => $record->isCancelled()),
                TextEntry::make('created_at')->label('Reçue')->dateTime('d/m à H:i'),
                TextEntry::make('prep_minutes')->label('Préparation annoncée')->suffix(' min')->visible(fn ($record) => filled($record->prep_minutes)),
                TextEntry::make('ready_at')->label('Prête')->dateTime('d/m à H:i')->visible(fn ($record) => filled($record->ready_at)),
                TextEntry::make('refusal_reason')->label('Motif de refus')->columnSpanFull()->visible(fn ($record) => filled($record->refusal_reason)),
            ]),
        ]);
    }
}
