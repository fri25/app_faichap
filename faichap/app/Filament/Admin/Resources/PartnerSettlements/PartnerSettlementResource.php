<?php

namespace App\Filament\Admin\Resources\PartnerSettlements;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\PartnerSettlements\Pages\CreatePartnerSettlement;
use App\Filament\Admin\Resources\PartnerSettlements\Pages\EditPartnerSettlement;
use App\Filament\Admin\Resources\PartnerSettlements\Pages\ListPartnerSettlements;
use App\Filament\Admin\Resources\PartnerSettlements\Schemas\PartnerSettlementForm;
use App\Filament\Admin\Resources\PartnerSettlements\Tables\PartnerSettlementsTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\PartnerSettlement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PartnerSettlementResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'finance';

    protected static ?string $model = PartnerSettlement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Règlements';

    protected static ?string $modelLabel = 'règlement partenaire';

    protected static ?string $pluralModelLabel = 'règlements partenaires';

    public static function form(Schema $schema): Schema
    {
        return PartnerSettlementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerSettlementsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerSettlements::route('/'),
            'create' => CreatePartnerSettlement::route('/create'),
            'edit' => EditPartnerSettlement::route('/{record}/edit'),
        ];
    }
}
