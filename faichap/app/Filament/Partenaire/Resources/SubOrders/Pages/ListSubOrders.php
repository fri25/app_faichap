<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Pages;

use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListSubOrders extends ListRecords
{
    protected static string $resource = SubOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
