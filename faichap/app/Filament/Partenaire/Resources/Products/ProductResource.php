<?php

namespace App\Filament\Partenaire\Resources\Products;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Partenaire\Concerns\ScopedToPartner;
use App\Filament\Partenaire\Resources\Products\Pages\EditProduct;
use App\Filament\Partenaire\Resources\Products\Pages\ListProducts;
use App\Filament\Partenaire\Resources\Products\Schemas\ProductForm;
use App\Filament\Partenaire\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Catalogue et disponibilités du partenaire connecté. */
class ProductResource extends Resource
{
    use FrenchLabels, ScopedToPartner;

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Catalogue';

    protected static ?string $modelLabel = 'produit';

    protected static ?string $pluralModelLabel = 'catalogue & disponibilités';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
