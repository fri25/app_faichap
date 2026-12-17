<?php

namespace App\Filament\Admin\Resources\Deliveries\Pages;

use App\Filament\Admin\Resources\Deliveries\DeliveryResource;
use Filament\Resources\Pages\ListRecords;

class ListDeliveries extends ListRecords
{
    protected static string $resource = DeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
