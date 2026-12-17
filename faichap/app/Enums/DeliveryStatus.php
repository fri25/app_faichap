<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'une course.
 */
enum DeliveryStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case AAffecter = 'a_affecter';
    case Affectee = 'affectee';
    case EnRecuperation = 'en_recuperation';
    case EnLivraison = 'en_livraison';
    case Livree = 'livree';
    case Annulee = 'annulee';

    public function getLabel(): string
    {
        return match ($this) {
            self::AAffecter => 'À affecter',
            self::Affectee => 'Affectée',
            self::EnRecuperation => 'Récupération en cours',
            self::EnLivraison => 'En livraison',
            self::Livree => 'Livrée',
            self::Annulee => 'Annulée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AAffecter => 'warning',
            self::Affectee => 'info',
            self::EnRecuperation => 'warning',
            self::EnLivraison => 'primary',
            self::Livree => 'success',
            self::Annulee => 'danger',
        };
    }
}
