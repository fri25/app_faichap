<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de partenaire.
 */
enum PartnerType: string implements HasColor, HasLabel
{
    use HasOptions;

    case Restaurant = 'restaurant';
    case Commerce = 'commerce';

    public function getLabel(): string
    {
        return match ($this) {
            self::Restaurant => 'Restaurant',
            self::Commerce => 'Commerce',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Restaurant => 'primary',
            self::Commerce => 'info',
        };
    }
}
