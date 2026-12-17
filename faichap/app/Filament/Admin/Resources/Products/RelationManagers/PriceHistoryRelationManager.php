<?php

namespace App\Filament\Admin\Resources\Products\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Historique horodaté des prix, avec l'auteur (section 3.2). */
class PriceHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'priceHistory';

    protected static ?string $title = 'Historique des prix';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $price = fn (string $old, string $new) => fn ($record) => $record->{$old} === null || $record->{$old} === $record->{$new}
            ? number_format($record->{$new}, 0, ',', ' ').' F'
            : number_format($record->{$old}, 0, ',', ' ').' → '.number_format($record->{$new}, 0, ',', ' ').' F';

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('author'))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                TextColumn::make('author.name')->label('Auteur')->placeholder('Système'),
                TextColumn::make('usual')->label('Habituel')->state($price('old_usual_price', 'new_usual_price')),
                TextColumn::make('partner')->label('Partenaire')->state($price('old_partner_price', 'new_partner_price')),
                TextColumn::make('public')->label('Public')->state($price('old_public_price', 'new_public_price')),
                TextColumn::make('reason')->label('Motif')->placeholder('—'),
            ]);
    }
}
