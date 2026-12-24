<?php

namespace App\Filament\Admin\Resources\FlashSales\Tables;

use App\Models\FlashSale;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlashSalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('product.partner'))
            ->defaultSort('ends_at', 'desc')
            ->columns([
                TextColumn::make('product.name')->label('Produit')->searchable()->description(fn (FlashSale $f) => $f->product?->partner?->name),
                TextColumn::make('flash_price')->label('Prix flash')->suffix(' F')->numeric(thousandsSeparator: ' ')
                    ->description(fn (FlashSale $f) => 'au lieu de '.number_format($f->product?->public_price ?? 0, 0, ',', ' ').' F'),
                TextColumn::make('sold')->label('Vendus / stock')->formatStateUsing(fn (FlashSale $f) => "{$f->sold} / {$f->stock}"),
                TextColumn::make('starts_at')->label('Début')->dateTime('d/m H:i'),
                TextColumn::make('ends_at')->label('Fin')->dateTime('d/m H:i'),
                TextColumn::make('state')->label('État')->badge()
                    ->state(fn (FlashSale $f) => match (true) {
                        ! $f->is_active => 'Désactivée',
                        $f->starts_at->isFuture() => 'Programmée',
                        $f->ends_at->isPast() => 'Terminée',
                        $f->remaining() === 0 => 'Épuisée',
                        default => 'En cours',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'En cours' => 'success', 'Programmée' => 'info', 'Épuisée' => 'warning', default => 'gray',
                    }),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                Filter::make('running')->label('En cours')->query(fn (Builder $q) => $q->running()),
            ])
            ->recordActions([EditAction::make()]);
    }
}
