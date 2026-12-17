<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Support\Roles;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['roles', 'partner']))
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->searchable(),
                TextColumn::make('roles.name')->label('Profil')->badge()
                    ->formatStateUsing(fn (string $state) => Roles::LABELS[$state] ?? $state),
                TextColumn::make('partner.name')->label('Partenaire')->placeholder('—'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
                TextColumn::make('last_login_at')->label('Dernière connexion')->since()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Profil')->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => Roles::LABELS[$record->name] ?? $record->name),
            ])
            ->recordActions([EditAction::make()]);
    }
}
