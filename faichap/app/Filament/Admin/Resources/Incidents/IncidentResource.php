<?php

namespace App\Filament\Admin\Resources\Incidents;

use App\Enums\IncidentStatus;
use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\Incidents\Pages\ListIncidents;
use App\Filament\Admin\Resources\Incidents\Tables\IncidentsTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\Incident;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Incidents signalés par les livreurs, suivis jusqu'à leur résolution (section 4.8). */
class IncidentResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'livreurs';

    protected static ?string $model = Incident::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Livreurs';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'incident';

    protected static ?string $pluralModelLabel = 'incidents';

    public static function getNavigationBadge(): ?string
    {
        $open = Incident::where('status', '!=', IncidentStatus::Resolu)->count();

        return $open ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return IncidentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIncidents::route('/'),
        ];
    }
}
