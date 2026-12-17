<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Réponse du livreur à une course affectée.
 */
enum CourierAcceptance: string implements HasColor, HasLabel
{
    use HasOptions;

    case Proposee = 'proposee';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';

    public function getLabel(): string
    {
        return match ($this) {
            self::Proposee => 'Proposée',
            self::Acceptee => 'Acceptée',
            self::Refusee => 'Refusée (indisponible)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Proposee => 'warning',
            self::Acceptee => 'success',
            self::Refusee => 'danger',
        };
    }
}
