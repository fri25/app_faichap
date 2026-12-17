<?php

namespace App\Filament\Partenaire\Resources\Products\Pages;

use App\Filament\Partenaire\Resources\Products\ProductResource;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
