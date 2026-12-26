<?php

namespace App\Filament\Admin\Resources\FlashSales;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\FlashSales\Pages\CreateFlashSale;
use App\Filament\Admin\Resources\FlashSales\Pages\EditFlashSale;
use App\Filament\Admin\Resources\FlashSales\Pages\ListFlashSales;
use App\Filament\Admin\Resources\FlashSales\Schemas\FlashSaleForm;
use App\Filament\Admin\Resources\FlashSales\Tables\FlashSalesTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\FlashSale;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Ventes flash : prix réduit, stock limité, période (section « Ventes Flash » de l'accueil). */
class FlashSaleResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'promotions';

    protected static ?string $model = FlashSale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Partenaires & catalogues';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'vente flash';

    protected static ?string $pluralModelLabel = 'ventes flash';

    public static function form(Schema $schema): Schema
    {
        return FlashSaleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FlashSalesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlashSales::route('/'),
            'create' => CreateFlashSale::route('/create'),
            'edit' => EditFlashSale::route('/{record}/edit'),
        ];
    }
}
