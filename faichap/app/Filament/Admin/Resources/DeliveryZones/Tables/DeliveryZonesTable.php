<?php

namespace App\Filament\Admin\Resources\DeliveryZones\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DeliveryZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Quartier')->searchable(),
                TextColumn::make('supplement')->label('Supplément')->suffix(' FCFA')->numeric(thousandsSeparator: ' ')->sortable(),
                ToggleColumn::make('is_active')->label('Desservie'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
