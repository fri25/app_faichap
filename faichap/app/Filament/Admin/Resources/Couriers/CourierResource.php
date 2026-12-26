<?php

namespace App\Filament\Admin\Resources\Couriers;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\Couriers\Pages\CreateCourier;
use App\Filament\Admin\Resources\Couriers\Pages\EditCourier;
use App\Filament\Admin\Resources\Couriers\Pages\ListCouriers;
use App\Filament\Admin\Resources\Couriers\Schemas\CourierForm;
use App\Filament\Admin\Resources\Couriers\Tables\CouriersTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\Courier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CourierResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'livreurs';

    protected static ?string $model = Courier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Livreurs';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'livreur';

    protected static ?string $pluralModelLabel = 'livreurs';

    public static function form(Schema $schema): Schema
    {
        return CourierForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CouriersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCouriers::route('/'),
            'create' => CreateCourier::route('/create'),
            'edit' => EditCourier::route('/{record}/edit'),
        ];
    }
}
