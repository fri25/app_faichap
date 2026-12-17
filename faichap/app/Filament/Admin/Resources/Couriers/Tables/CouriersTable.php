<?php

namespace App\Filament\Admin\Resources\Couriers\Tables;

use App\Enums\DeliveryStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CouriersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user')
                ->withCount(['deliveries as active_deliveries_count' => fn ($q) => $q->whereIn('status', [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation, DeliveryStatus::EnLivraison])])
                ->withCount(['deliveries as delivered_count' => fn ($q) => $q->where('status', DeliveryStatus::Livree)])
                ->withSum(['earnings as earnings_due' => fn ($q) => $q->where('status', 'du')], 'amount'))
            ->columns([
                TextColumn::make('user.name')->label('Nom')->searchable(),
                TextColumn::make('user.phone')->label('Téléphone')->searchable(),
                TextColumn::make('vehicle')->label('Véhicule')->placeholder('—'),
                ToggleColumn::make('is_available')->label('Disponible'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
                TextColumn::make('active_deliveries_count')->label('Courses en cours'),
                TextColumn::make('delivered_count')->label('Livrées'),
                TextColumn::make('earnings_due')->label('Gains dus')->suffix(' F')->numeric(thousandsSeparator: ' ')->placeholder('0 F'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
