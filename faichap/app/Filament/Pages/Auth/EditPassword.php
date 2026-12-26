<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Schema;

/** « Mon mot de passe » : chacun choisit le sien, FaiChap ne connaît que celui de la création du compte. */
class EditPassword extends EditProfile
{
    public static function getLabel(): string
    {
        return 'Mon mot de passe';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getPasswordFormComponent()->required()->helperText('8 caractères au moins, avec des lettres et des chiffres.'),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }
}
