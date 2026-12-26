<?php

namespace App\Filament\Pages\Auth;

use App\Support\Phone;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Connexion aux panels admin et partenaire par numéro de téléphone + mot de passe.
 * Le téléphone est l'identifiant principal de FaiChap (section 5).
 */
class Login extends BaseLogin
{
    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return filament()->getCurrentPanel()?->getId() === 'partenaire' ? 'Espace partenaire' : 'Administration';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('phone')
            ->label('Numéro de téléphone')
            ->placeholder('01 XX XX XX XX')
            ->tel()
            ->required()
            ->autocomplete('tel')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'phone' => Phone::normalize($data['phone']),
            'password' => $data['password'],
            'is_active' => true,
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.phone' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
