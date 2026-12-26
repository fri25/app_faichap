<?php

namespace App\Filament\Pages\Auth;

use App\Support\Phone;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Connexion aux panels admin et partenaire par numéro de téléphone + mot de passe.
 * Le téléphone est l'identifiant principal de FaiChap (section 5).
 */
class Login extends BaseLogin
{
    private const MAX_FAILURES = 10;

    /** Filament limite déjà les essais par adresse IP ; ici, par numéro : changer d'adresse ne suffit plus. */
    public function authenticate(): ?LoginResponse
    {
        $key = 'panel-login:'.Phone::normalize((string) ($this->data['phone'] ?? ''));

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
            throw ValidationException::withMessages([
                'data.phone' => sprintf('Trop d’essais pour ce numéro. Réessayez dans %d min.', max(1, (int) ceil(RateLimiter::availableIn($key) / 60))),
            ]);
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $e) {
            RateLimiter::hit($key, 900);

            throw $e;
        }

        if ($response !== null) {
            RateLimiter::clear($key);
        }

        return $response;
    }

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
