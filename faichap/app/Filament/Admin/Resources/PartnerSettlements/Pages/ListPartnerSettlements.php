<?php

namespace App\Filament\Admin\Resources\PartnerSettlements\Pages;

use App\Filament\Admin\Resources\PartnerSettlements\PartnerSettlementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerSettlements extends ListRecords
{
    protected static string $resource = PartnerSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
