<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type d'étape d'une course.
 */
enum DeliveryStopType: string implements HasColor, HasLabel
{
    use HasOptions;

    case Retrait = 'retrait';
    case Livraison = 'livraison';

    public function getLabel(): string
    {
        return match ($this) {
            self::Retrait => 'Retrait',
            self::Livraison => 'Livraison',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Retrait => 'info',
            self::Livraison => 'primary',
        };
    }
}
