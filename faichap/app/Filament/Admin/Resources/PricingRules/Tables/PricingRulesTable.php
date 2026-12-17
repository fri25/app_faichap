<?php

namespace App\Filament\Admin\Resources\PricingRules\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PricingRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('effective_from', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nom'),
                TextColumn::make('base_fee')->label('Base')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('extra_pickup_fee')->label('Par retrait suppl.')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('per_km_fee')->label('Par km')->suffix(' F')->placeholder('—'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('effective_from')->label('Depuis')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
