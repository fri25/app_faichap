<?php

namespace App\Filament\Admin\Resources\CuisineCategories\Pages;

use App\Filament\Admin\Resources\CuisineCategories\CuisineCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCuisineCategories extends ListRecords
{
    protected static string $resource = CuisineCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
