<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Pages;

use App\Enums\SubOrderStatus;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSubOrders extends ListRecords
{
    protected static string $resource = SubOrderResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'en_cours' => Tab::make('À traiter')->modifyQueryUsing(fn (Builder $query) => $query->inProgress()),
            'passees' => Tab::make('Passées')->modifyQueryUsing(fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereIn('status', [SubOrderStatus::Recuperee, SubOrderStatus::Refusee])
                ->orWhereHas('order', fn (Builder $o) => $o->whereNotNull('cancelled_at')))),
            'toutes' => Tab::make('Toutes'),
        ];
    }
}
