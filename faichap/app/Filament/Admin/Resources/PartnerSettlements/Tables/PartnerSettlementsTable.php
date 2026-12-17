<?php

namespace App\Filament\Admin\Resources\PartnerSettlements\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PartnerSettlementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['partner', 'recorder']))
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('paid_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('partner.name')->label('Partenaire')->searchable(),
                TextColumn::make('amount')->label('Montant')->suffix(' FCFA')->numeric(thousandsSeparator: ' ')->weight('bold')
                    ->summarize(Sum::make()->label('Total')->suffix(' FCFA')),
                TextColumn::make('method')->label('Mode')->badge(),
                TextColumn::make('reference')->label('Référence')->placeholder('—'),
                TextColumn::make('recorder.name')->label('Enregistré par')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('partner_id')->label('Partenaire')->relationship('partner', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
