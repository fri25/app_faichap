<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'une étape de course.
 */
enum DeliveryStopStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnAttente = 'en_attente';
    case Faite = 'faite';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Faite => 'Faite',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'gray',
            self::Faite => 'success',
        };
    }
}
