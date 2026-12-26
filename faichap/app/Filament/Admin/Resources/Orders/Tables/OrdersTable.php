<?php

namespace App\Filament\Admin\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['subOrders.partner', 'delivery.courier.user']))
            ->defaultSort('created_at', 'desc')
            ->poll('15s')
            ->columns([
                TextColumn::make('reference')->label('Commande')->searchable()->weight('bold')
                    ->description(fn (Order $o) => $o->created_at->format('d/m H:i')),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('customer_name')->label('Client')->searchable(['customer_name', 'customer_phone'])
                    ->description(fn (Order $o) => $o->zone_name),
                TextColumn::make('restaurants')->label('Restaurants')
                    ->state(fn (Order $o) => $o->subOrders->map(fn ($s) => $s->partner->name)->all())
                    ->badge()->color('gray')->listWithLineBreaks(),
                TextColumn::make('total')->label('Total')->suffix(' F')->numeric(thousandsSeparator: ' ')->sortable(),
                TextColumn::make('payment_status')->label('Paiement')->badge()->wrap()
                    ->description(fn (Order $o) => $o->payment_method?->getLabel()),
                TextColumn::make('delivery.courier.user.name')->label('Livreur')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(OrderStatus::class)->multiple(),
                SelectFilter::make('payment_status')->label('Paiement')->options(PaymentStatus::class),
                SelectFilter::make('partner')->label('Restaurant')
                    ->relationship('subOrders.partner', 'name'),
                Filter::make('today')->label('Aujourd’hui')->query(fn (Builder $q) => $q->whereDate('created_at', today())),
            ])
            ->recordActions([ViewAction::make()->iconButton()]);
    }
}
