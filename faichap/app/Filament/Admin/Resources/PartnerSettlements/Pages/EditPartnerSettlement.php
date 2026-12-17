<?php

namespace App\Filament\Admin\Resources\PartnerSettlements\Pages;

use App\Filament\Admin\Resources\PartnerSettlements\PartnerSettlementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPartnerSettlement extends EditRecord
{
    protected static string $resource = PartnerSettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
