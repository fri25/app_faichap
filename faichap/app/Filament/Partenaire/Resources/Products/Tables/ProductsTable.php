<?php

namespace App\Filament\Partenaire\Resources\Products\Tables;

use App\Enums\ProductStatus;
use App\Filament\Actions\ShareCardAction;
use App\Models\Product;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Produit')->searchable()->description(fn (Product $p) => $p->category?->name),
                TextColumn::make('partner_price')->label('Mon prix')->suffix(' F')->numeric(thousandsSeparator: ' ')
                    ->description(fn (Product $p) => $p->proposed_partner_price ? 'Proposé : '.number_format($p->proposed_partner_price, 0, ',', ' ').' F' : null),
                TextColumn::make('public_price')->label('Prix public')->suffix(' F')->numeric(thousandsSeparator: ' '),
                // Menu du jour : ON/OFF en un clic.
                SelectColumn::make('status')->label('Statut')->options(ProductStatus::options())->selectablePlaceholder(false),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(ProductStatus::class)])
            ->recordActions([ShareCardAction::make(), EditAction::make()->label('Modifier')]);
    }
}
