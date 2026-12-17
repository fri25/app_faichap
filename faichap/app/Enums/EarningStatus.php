<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut de la rémunération d'un livreur.
 */
enum EarningStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case Du = 'du';
    case Paye = 'paye';

    public function getLabel(): string
    {
        return match ($this) {
            self::Du => 'Dû',
            self::Paye => 'Payé',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Du => 'warning',
            self::Paye => 'success',
        };
    }
}
