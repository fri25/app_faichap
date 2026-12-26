<?php

namespace App\Filament\Partenaire\Widgets;

use App\Enums\SubOrderStatus;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use App\Filament\Partenaire\Resources\SubOrders\Tables\SubOrdersTable;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Les commandes à traiter, avec leurs boutons, dès l'arrivée dans l'espace restaurant. */
class CommandesATraiter extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return SubOrdersTable::configure($table)
            ->query(fn () => SubOrderResource::getEloquentQuery()->inProgress())
            ->heading('À traiter maintenant')
            // Celles qui attendent une réponse d'abord, puis de la plus ancienne à la plus récente.
            ->defaultSort(fn ($query) => $query->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SubOrderStatus::EnAttente->value])->orderBy('created_at'))
            ->filters([])
            ->searchable(false)
            ->paginated(false)
            ->emptyStateIcon('heroicon-o-check-circle')
            ->emptyStateHeading('Aucune commande à traiter')
            ->emptyStateDescription('La prochaine s’affichera ici.');
    }
}
