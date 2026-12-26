<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        activity('utilisateurs')->performedOn($this->record)->causedBy(auth()->user())
            ->withProperties(['profil' => $this->record->roles()->pluck('name')->all()])
            ->log('Compte créé');
    }
}
