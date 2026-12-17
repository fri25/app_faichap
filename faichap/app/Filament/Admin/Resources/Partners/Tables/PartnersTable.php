<?php

namespace App\Filament\Admin\Resources\Partners\Tables;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Models\Partner;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('zone')->withCount('products'))
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->description(fn (Partner $p) => $p->category),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('zone.name')->label('Quartier')->placeholder('—'),
                TextColumn::make('products_count')->label('Produits')->sortable(),
                ToggleColumn::make('is_open')->label('Ouvert'),
                TextColumn::make('private_phone')->label('Contact privé')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(PartnerStatus::class),
                SelectFilter::make('type')->label('Type')->options(PartnerType::class),
            ])
            ->recordActions([
                // Validation d'une demande d'adhésion.
                Action::make('validate')->label('Valider')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (Partner $p) => $p->status === PartnerStatus::EnValidation)
                    ->requiresConfirmation()
                    ->action(fn (Partner $p) => $p->update([
                        'status' => PartnerStatus::Actif,
                        'validated_at' => now(),
                        'validated_by' => auth()->id(),
                    ])),
                EditAction::make(),
            ]);
    }
}
