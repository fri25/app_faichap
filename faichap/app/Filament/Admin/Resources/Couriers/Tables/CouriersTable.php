<?php

namespace App\Filament\Admin\Resources\Couriers\Tables;

use App\Enums\DeliveryStatus;
use App\Enums\EarningStatus;
use App\Models\Courier;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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
            ->recordActions([
                // Versement des gains dus (montants figés à chaque livraison).
                Action::make('payEarnings')->label('Verser les gains')->icon('heroicon-o-banknotes')->color('success')
                    ->visible(fn (Courier $record) => (int) $record->earnings_due > 0)
                    ->modalDescription(fn (Courier $record) => sprintf('Marquer comme payés %s FCFA de gains dus à %s.', number_format((int) $record->earnings_due, 0, ',', ' '), $record->name))
                    ->schema([TextInput::make('reference')->label('Référence du versement')->required()])
                    ->action(function (Courier $record, array $data) {
                        $count = $record->earnings()->where('status', EarningStatus::Du)
                            ->update(['status' => EarningStatus::Paye, 'paid_at' => now(), 'payment_reference' => $data['reference']]);
                        activity('finance')->performedOn($record)->causedBy(auth()->user())->log("Gains versés ({$count} course(s)), réf. {$data['reference']}");
                        Notification::make()->success()->title('Gains marqués comme payés')->send();
                    }),
                EditAction::make(),
            ]);
    }
}
