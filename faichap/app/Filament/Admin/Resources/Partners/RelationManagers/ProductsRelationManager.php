<?php

namespace App\Filament\Admin\Resources\Partners\RelationManagers;

use App\Filament\Admin\Resources\Products\Schemas\ProductForm;
use App\Filament\Admin\Resources\Products\Tables\ProductsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/** Catalogue du partenaire, directement depuis sa fiche. */
class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'Catalogue';

    public function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema, withPartner: false);
    }

    public function table(Table $table): Table
    {
        return ProductsTable::configure($table, withPartner: false)
            ->headerActions([CreateAction::make()]);
    }
}
