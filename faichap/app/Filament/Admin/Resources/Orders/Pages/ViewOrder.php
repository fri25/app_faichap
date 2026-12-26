<?php

namespace App\Filament\Admin\Resources\Orders\Pages;

use App\Filament\Actions\OrderActions;
use App\Filament\Admin\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Commande '.$this->getRecord()->reference;
    }

    protected function getHeaderActions(): array
    {
        return OrderActions::all();
    }
}
