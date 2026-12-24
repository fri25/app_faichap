<?php

namespace App\Filament\Admin\Resources\Deliveries\RelationManagers;

use App\Enums\DeliveryStopStatus;
use App\Enums\DeliveryStopType;
use App\Filament\Actions\DeliveryActions;
use App\Filament\Actions\RunsWorkflow;
use App\Models\Courier;
use App\Models\DeliveryStop;
use App\Services\DeliveryWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Étapes ordonnées de la tournée : retraits puis livraison. */
class StopsRelationManager extends RelationManager
{
    protected static string $relationship = 'stops';

    protected static ?string $title = 'Étapes de la tournée';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['subOrder', 'courier.user', 'delivery']))
            ->defaultSort('sequence')
            ->paginated(false)
            ->columns([
                TextColumn::make('sequence')->label('#'),
                TextColumn::make('type')->label('Étape')->badge(),
                TextColumn::make('address')->label('Lieu'),
                TextColumn::make('subOrder.status')->label('Restaurant')->badge()->placeholder('—'),
                TextColumn::make('courier.user.name')->label('Livreur de l’étape')->placeholder('Celui de la course'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->description(fn (DeliveryStop $s) => $s->completed_at?->format('H:i')),
            ])
            ->recordActions([
                Action::make('pickUp')->label('Récupéré')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (DeliveryStop $record) => $record->type === DeliveryStopType::Retrait && $record->status === DeliveryStopStatus::EnAttente)
                    ->requiresConfirmation()
                    ->action(fn (DeliveryStop $record) => RunsWorkflow::run(
                        fn () => app(DeliveryWorkflow::class)->pickUp($record, auth()->user()),
                        'Produits récupérés',
                    )),
                Action::make('reassign')->label('Réaffecter l’étape')->icon('heroicon-o-arrows-right-left')->color('gray')
                    ->visible(fn (DeliveryStop $record) => $record->status === DeliveryStopStatus::EnAttente)
                    ->schema([Select::make('courier_id')->label('Livreur')->options(fn () => DeliveryActions::courierOptions())->required()])
                    ->action(fn (DeliveryStop $record, array $data) => RunsWorkflow::run(
                        fn () => app(DeliveryWorkflow::class)->reassignStop($record, Courier::findOrFail($data['courier_id']), auth()->user()),
                        'Étape réaffectée',
                    )),
            ]);
    }
}
