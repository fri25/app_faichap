<?php

namespace App\Filament\Admin\Resources\Incidents\Tables;

use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Filament\Actions\RunsWorkflow;
use App\Models\Incident;
use App\Services\DeliveryWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IncidentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['delivery', 'courier.user', 'resolver']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Signalé')->dateTime('d/m H:i')->description(fn (Incident $i) => $i->created_at->diffForHumans()),
                TextColumn::make('delivery.reference')->label('Course')
                    ->url(fn (Incident $i) => url('/admin/deliveries/'.$i->delivery_id)),
                TextColumn::make('courier.user.name')->label('Livreur')->placeholder('—'),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('details')->label('Détails')->wrap()->limit(80)->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->description(fn (Incident $i) => $i->resolution),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(IncidentStatus::class)->default(IncidentStatus::Ouvert->value),
                SelectFilter::make('type')->label('Type')->options(IncidentType::class),
            ])
            ->recordActions([
                Action::make('resolve')->label('Résoudre')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Incident $record) => $record->status !== IncidentStatus::Resolu)
                    ->schema([Textarea::make('resolution')->label('Solution apportée')->required()])
                    ->action(fn (Incident $record, array $data) => RunsWorkflow::run(
                        fn () => app(DeliveryWorkflow::class)->resolveIncident($record, $data['resolution'], auth()->user()),
                        'Incident résolu',
                    )),
            ]);
    }
}
