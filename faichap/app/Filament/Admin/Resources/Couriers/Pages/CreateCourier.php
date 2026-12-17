<?php

namespace App\Filament\Admin\Resources\Couriers\Pages;

use App\Filament\Admin\Resources\Couriers\CourierResource;
use App\Support\Roles;
use Filament\Resources\Pages\CreateRecord;

class CreateCourier extends CreateRecord
{
    protected static string $resource = CourierResource::class;

    protected function afterCreate(): void
    {
        $this->record->user->assignRole(Roles::LIVREUR);
    }
}
