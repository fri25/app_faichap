<?php

namespace App\Filament\Admin\Resources\Orders\RelationManagers;

use App\Filament\Actions\SubOrderActions;
use App\Models\SubOrder;
use App\Support\Roles;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Sous-commandes par restaurant. FaiChap peut agir pour un restaurant
 * (ex. réponse reçue par téléphone) : l'action est journalisée à son nom.
 */
class SubOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'subOrders';

    protected static ?string $title = 'Sous-commandes par restaurant';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['partner', 'items', 'order']))
            ->poll('10s')
            ->columns([
                TextColumn::make('partner.name')->label('Restaurant')->weight('bold'),
                TextColumn::make('items_summary')->label('Produits')->wrap()
                    ->state(fn (SubOrder $s) => $s->items->map(fn ($i) => $i->quantity.' × '.$i->product_name.($i->note ? " ({$i->note})" : ''))->join(', ')),
                TextColumn::make('subtotal_partner')->label('Dû au restaurant')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('subtotal_public')->label('Prix public')->suffix(' F')->numeric(thousandsSeparator: ' '),
                TextColumn::make('status')->label('Statut')->badge()
                    ->description(fn (SubOrder $s) => $s->refusal_reason ?? ($s->prep_minutes ? "Préparation : {$s->prep_minutes} min" : null)),
            ])
            // Le comptable consulte ; seul le module « commandes » répond pour un restaurant.
            ->recordActions(auth()->user()?->can(Roles::permission('commandes')) ? SubOrderActions::all() : []);
    }
}
