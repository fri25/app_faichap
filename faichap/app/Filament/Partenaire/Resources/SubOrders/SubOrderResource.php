<?php

namespace App\Filament\Partenaire\Resources\SubOrders;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Partenaire\Concerns\ScopedToPartner;
use App\Filament\Partenaire\Resources\SubOrders\Pages\ListSubOrders;
use App\Filament\Partenaire\Resources\SubOrders\Pages\ViewSubOrder;
use App\Filament\Partenaire\Resources\SubOrders\Schemas\SubOrderInfolist;
use App\Filament\Partenaire\Resources\SubOrders\Tables\SubOrdersTable;
use App\Models\SubOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Commandes reçues par le partenaire connecté (sa sous-commande uniquement). */
class SubOrderResource extends Resource
{
    use FrenchLabels, ScopedToPartner;

    protected static ?string $model = SubOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Commandes';

    protected static ?string $modelLabel = 'commande';

    protected static ?string $pluralModelLabel = 'commandes reçues';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->awaitingAnswer()->count();

        return $pending ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubOrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubOrders::route('/'),
            'view' => ViewSubOrder::route('/{record}'),
        ];
    }
}
