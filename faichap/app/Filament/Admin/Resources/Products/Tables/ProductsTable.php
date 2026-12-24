<?php

namespace App\Filament\Admin\Resources\Products\Tables;

use App\Enums\ProductStatus;
use App\Filament\Actions\ShareCardAction;
use App\Models\Product;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table, bool $withPartner = true): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['partner', 'category']))
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Produit')->searchable()->description(fn (Product $p) => $p->category?->name),
                TextColumn::make('partner.name')->label('Partenaire')->searchable()->visible($withPartner),
                TextColumn::make('usual_price')->label('Habituel')->suffix(' F')->numeric(thousandsSeparator: ' ')->toggleable(),
                TextColumn::make('partner_price')->label('Partenaire')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('public_price')->label('Public')->suffix(' F')->numeric(thousandsSeparator: ' ')->weight('bold'),
                TextColumn::make('margin')->label('Marge')->suffix(' F')->state(fn (Product $p) => $p->margin),
                SelectColumn::make('status')->label('Statut')->options(ProductStatus::options())->selectablePlaceholder(false),
            ])
            ->filters([
                SelectFilter::make('partner_id')->label('Partenaire')->relationship('partner', 'name')->visible($withPartner),
                SelectFilter::make('status')->label('Statut')->options(ProductStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([ShareCardAction::make(), EditAction::make()]);
    }
}
