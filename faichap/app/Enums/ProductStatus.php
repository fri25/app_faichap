<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'un produit au catalogue.
 */
enum ProductStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case Disponible = 'disponible';
    case Indisponible = 'indisponible';
    case Masque = 'masque';

    public function getLabel(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Indisponible => 'Indisponible',
            self::Masque => 'Masqué',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Disponible => 'success',
            self::Indisponible => 'warning',
            self::Masque => 'gray',
        };
    }
}
