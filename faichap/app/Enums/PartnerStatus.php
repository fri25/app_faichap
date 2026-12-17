<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'un partenaire (adhésion).
 */
enum PartnerStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnValidation = 'en_validation';
    case Actif = 'actif';
    case Suspendu = 'suspendu';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnValidation => 'En validation',
            self::Actif => 'Actif',
            self::Suspendu => 'Suspendu',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnValidation => 'warning',
            self::Actif => 'success',
            self::Suspendu => 'danger',
        };
    }
}
