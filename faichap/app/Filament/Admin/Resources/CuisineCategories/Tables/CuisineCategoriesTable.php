<?php

namespace App\Filament\Admin\Resources\CuisineCategories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CuisineCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('products'))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')->label('')->collection('image')->conversion('thumb')->circular(),
                TextColumn::make('icon')->label(''),
                TextColumn::make('name')->label('Nom')->searchable()->description(fn ($record) => $record->subtitle),
                TextColumn::make('products_count')->label('Produits'),
                ToggleColumn::make('is_active')->label('Sur l’accueil'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
