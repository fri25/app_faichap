<?php

namespace App\Filament\Admin\Resources\DeliveryZones;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\DeliveryZones\Pages\CreateDeliveryZone;
use App\Filament\Admin\Resources\DeliveryZones\Pages\EditDeliveryZone;
use App\Filament\Admin\Resources\DeliveryZones\Pages\ListDeliveryZones;
use App\Filament\Admin\Resources\DeliveryZones\Schemas\DeliveryZoneForm;
use App\Filament\Admin\Resources\DeliveryZones\Tables\DeliveryZonesTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\DeliveryZone;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeliveryZoneResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'parametres_integrations';

    protected static ?string $model = DeliveryZone::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'zone de livraison';

    protected static ?string $pluralModelLabel = 'zones de livraison';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return DeliveryZoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryZonesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveryZones::route('/'),
            'create' => CreateDeliveryZone::route('/create'),
            'edit' => EditDeliveryZone::route('/{record}/edit'),
        ];
    }
}
