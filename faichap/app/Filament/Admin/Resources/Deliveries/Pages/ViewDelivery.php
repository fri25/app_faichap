<?php

namespace App\Filament\Admin\Resources\Deliveries\Pages;

use App\Filament\Actions\DeliveryActions;
use App\Filament\Admin\Resources\Deliveries\DeliveryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDelivery extends ViewRecord
{
    protected static string $resource = DeliveryResource::class;

    public function getTitle(): string
    {
        return 'Course '.$this->getRecord()->reference;
    }

    protected function getHeaderActions(): array
    {
        return DeliveryActions::all();
    }
}
