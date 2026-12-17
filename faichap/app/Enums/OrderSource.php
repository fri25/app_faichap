<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Canal d'origine d'une commande ou d'une course.
 */
enum OrderSource: string implements HasColor, HasLabel
{
    use HasOptions;

    case Site = 'site';
    case Telephone = 'telephone';
    case Whatsapp = 'whatsapp';
    case Api = 'api';

    public function getLabel(): string
    {
        return match ($this) {
            self::Site => 'Site',
            self::Telephone => 'Téléphone',
            self::Whatsapp => 'WhatsApp',
            self::Api => 'API',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Site => 'primary',
            self::Telephone => 'gray',
            self::Whatsapp => 'success',
            self::Api => 'info',
        };
    }
}
