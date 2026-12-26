<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Pages;

use App\Filament\Actions\SubOrderActions;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSubOrder extends ViewRecord
{
    protected static string $resource = SubOrderResource::class;

    public function getTitle(): string
    {
        return 'Commande '.$this->getRecord()->order->reference;
    }

    protected function getHeaderActions(): array
    {
        return SubOrderActions::all();
    }
}
