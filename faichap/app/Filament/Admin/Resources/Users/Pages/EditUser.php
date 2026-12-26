<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<string, mixed> */
    private array $before = [];

    /** Droits du compte, pour le journal (section 5). Le mot de passe n'y figure jamais, seulement son changement. */
    private function access(): array
    {
        $user = $this->record->fresh();

        return [
            'profil' => $user->roles->pluck('name')->sort()->values()->all(),
            'actif' => $user->is_active,
            'partenaire' => $user->partner_id,
            'telephone' => $user->phone,
            'mot_de_passe' => $user->password,
        ];
    }

    protected function beforeSave(): void
    {
        $this->before = $this->access();
    }

    protected function afterSave(): void
    {
        $after = $this->access();
        $changed = array_filter($after, fn ($value, string $key) => $value !== $this->before[$key], ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            return;
        }

        $show = fn (array $values) => array_replace(array_intersect_key($values, $changed), isset($changed['mot_de_passe']) ? ['mot_de_passe' => 'masqué'] : []);
        activity('utilisateurs')->performedOn($this->record)->causedBy(auth()->user())
            ->withProperties(['avant' => $show($this->before), 'après' => $show($after)])
            ->log('Accès modifié : '.implode(', ', array_keys($changed)));
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
