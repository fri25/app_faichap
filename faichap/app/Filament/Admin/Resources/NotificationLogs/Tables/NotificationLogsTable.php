<?php

namespace App\Filament\Admin\Resources\NotificationLogs\Tables;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Models\NotificationLog;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class NotificationLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m H:i')->sortable(),
                TextColumn::make('channel')->label('Canal')->badge(),
                TextColumn::make('notification')->label('Message')
                    ->formatStateUsing(fn (string $state) => Str::of(class_basename($state))->snake(' ')->ucfirst()),
                TextColumn::make('recipient')->label('Destinataire')->searchable(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->description(fn (NotificationLog $l) => $l->fallback_of_id ? 'Repli SMS' : ($l->error ? Str::limit($l->error, 60) : null)),
                TextColumn::make('estimated_cost')->label('Coût estimé')
                    ->formatStateUsing(fn ($state, NotificationLog $l) => rtrim(rtrim(number_format((float) $state, 4, ',', ' '), '0'), ',').' '.$l->cost_currency)
                    ->summarize(Sum::make()->label('Total (devise mixte : filtrer par canal)')),
                TextColumn::make('delivered_at')->label('Délivré')->dateTime('H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('channel')->label('Canal')->options(NotificationChannel::class),
                SelectFilter::make('status')->label('Statut')->options(NotificationDeliveryStatus::class),
                Filter::make('month')->label('Ce mois-ci')->default()
                    ->query(fn (Builder $q) => $q->where('created_at', '>=', now()->startOfMonth())),
            ]);
    }
}
