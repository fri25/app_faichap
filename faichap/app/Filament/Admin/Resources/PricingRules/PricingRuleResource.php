<?php

namespace App\Filament\Admin\Resources\PricingRules;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\PricingRules\Pages\CreatePricingRule;
use App\Filament\Admin\Resources\PricingRules\Pages\EditPricingRule;
use App\Filament\Admin\Resources\PricingRules\Pages\ListPricingRules;
use App\Filament\Admin\Resources\PricingRules\Schemas\PricingRuleForm;
use App\Filament\Admin\Resources\PricingRules\Tables\PricingRulesTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\PricingRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PricingRuleResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'parametres_integrations';

    protected static ?string $model = PricingRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'règle tarifaire';

    protected static ?string $pluralModelLabel = 'règles tarifaires';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PricingRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PricingRulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPricingRules::route('/'),
            'create' => CreatePricingRule::route('/create'),
            'edit' => EditPricingRule::route('/{record}/edit'),
        ];
    }
}
