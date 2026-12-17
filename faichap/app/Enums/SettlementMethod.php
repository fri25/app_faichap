<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Mode de reversement à un partenaire.
 */
enum SettlementMethod: string implements HasColor, HasLabel
{
    use HasOptions;

    case MobileMoney = 'mobile_money';
    case Especes = 'especes';
    case Virement = 'virement';

    public function getLabel(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile Money',
            self::Especes => 'Espèces',
            self::Virement => 'Virement bancaire',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MobileMoney => 'warning',
            self::Especes => 'gray',
            self::Virement => 'info',
        };
    }
}
