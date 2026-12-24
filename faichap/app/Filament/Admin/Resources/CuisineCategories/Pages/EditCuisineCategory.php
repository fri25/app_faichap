<?php

namespace App\Filament\Admin\Resources\CuisineCategories\Pages;

use App\Filament\Admin\Resources\CuisineCategories\CuisineCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCuisineCategory extends EditRecord
{
    protected static string $resource = CuisineCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
