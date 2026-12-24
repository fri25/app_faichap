<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Pages;

use App\Filament\Actions\SubOrderActions;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSubOrder extends ViewRecord
{
    protected static string $resource = SubOrderResource::class;

    protected function getHeaderActions(): array
    {
        return SubOrderActions::all();
    }
}
