<?php

namespace App\Filament\Admin\Resources\Deliveries\Tables;

use App\Enums\DeliveryStatus;
use App\Enums\ServiceType;
use App\Models\Delivery;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeliveriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['courier.user', 'order']))
            ->defaultSort('created_at', 'desc')
            ->poll('15s')
            ->columns([
                TextColumn::make('reference')->label('Course')->searchable()->weight('bold')
                    ->description(fn (Delivery $d) => $d->order?->reference ?? 'Course manuelle'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('service_type')->label('Service')->wrap()->color('gray')
                    ->description(fn (Delivery $d) => $d->source->getLabel()),
                TextColumn::make('customer_name')->label('Client')->searchable(['customer_name', 'customer_phone']),
                TextColumn::make('courier.user.name')->label('Livreur')->placeholder('—')
                    ->description(fn (Delivery $d) => $d->courier_acceptance?->getLabel()),
                TextColumn::make('created_at')->label('Créée')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(DeliveryStatus::class)->multiple(),
                SelectFilter::make('service_type')->label('Service')->options(ServiceType::class),
                TernaryFilter::make('manual')->label('Type')->placeholder('Toutes')
                    ->trueLabel('Courses manuelles')->falseLabel('Commandes du site')
                    ->queries(true: fn (Builder $q) => $q->whereNull('order_id'), false: fn (Builder $q) => $q->whereNotNull('order_id')),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
