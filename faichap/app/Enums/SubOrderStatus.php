<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'une sous-commande (une par restaurant).
 */
enum SubOrderStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnAttente = 'en_attente';
    case Acceptee = 'acceptee';
    case EnPreparation = 'en_preparation';
    case Prete = 'prete';
    case Recuperee = 'recuperee';
    case Refusee = 'refusee';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Acceptee => 'Acceptée',
            self::EnPreparation => 'En préparation',
            self::Prete => 'Prête',
            self::Recuperee => 'Récupérée',
            self::Refusee => 'Refusée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'warning',
            self::Acceptee => 'info',
            self::EnPreparation => 'warning',
            self::Prete => 'success',
            self::Recuperee => 'success',
            self::Refusee => 'danger',
        };
    }
}
