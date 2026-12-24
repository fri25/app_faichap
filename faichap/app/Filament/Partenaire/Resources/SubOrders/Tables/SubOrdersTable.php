<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Tables;

use App\Enums\SubOrderStatus;
use App\Filament\Actions\SubOrderActions;
use App\Models\SubOrder;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SubOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['order', 'items']))
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('order.reference')->label('Commande')->weight('bold')
                    ->description(fn (SubOrder $s) => $s->created_at->format('d/m H:i')),
                TextColumn::make('items_summary')->label('Produits')
                    ->state(fn (SubOrder $s) => $s->items->map(fn ($i) => $i->quantity.' × '.$i->product_name)->join(', '))
                    ->wrap(),
                TextColumn::make('subtotal_partner')->label('Montant dû')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(SubOrderStatus::class)])
            ->recordActions([...SubOrderActions::all(), ViewAction::make()]);
    }
}
