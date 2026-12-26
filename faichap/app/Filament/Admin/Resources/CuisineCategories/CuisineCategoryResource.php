<?php

namespace App\Filament\Admin\Resources\CuisineCategories;

use App\Filament\Admin\Concerns\RequiresModule;
use App\Filament\Admin\Resources\CuisineCategories\Pages\CreateCuisineCategory;
use App\Filament\Admin\Resources\CuisineCategories\Pages\EditCuisineCategory;
use App\Filament\Admin\Resources\CuisineCategories\Pages\ListCuisineCategories;
use App\Filament\Admin\Resources\CuisineCategories\Schemas\CuisineCategoryForm;
use App\Filament\Admin\Resources\CuisineCategories\Tables\CuisineCategoriesTable;
use App\Filament\Concerns\FrenchLabels;
use App\Models\CuisineCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Catégories de l'accueil : « Que voulez-vous manger aujourd'hui ? ». */
class CuisineCategoryResource extends Resource
{
    use FrenchLabels, RequiresModule;

    protected static string $module = 'partenaires_catalogues';

    protected static ?string $model = CuisineCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Partenaires & catalogues';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Catégories';

    protected static ?string $modelLabel = 'catégorie';

    protected static ?string $pluralModelLabel = 'catégories de l’accueil';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CuisineCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CuisineCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCuisineCategories::route('/'),
            'create' => CreateCuisineCategory::route('/create'),
            'edit' => EditCuisineCategory::route('/{record}/edit'),
        ];
    }
}
