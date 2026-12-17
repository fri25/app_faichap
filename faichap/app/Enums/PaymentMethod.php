<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Moyen de paiement choisi par le client (le prestataire reste à définir, section 6).
 */
enum PaymentMethod: string implements HasColor, HasLabel
{
    use HasOptions;

    case MtnMomo = 'mtn_momo';
    case MoovMoney = 'moov_money';
    case Especes = 'especes';

    public function getLabel(): string
    {
        return match ($this) {
            self::MtnMomo => 'MTN Mobile Money',
            self::MoovMoney => 'Moov Money',
            self::Especes => 'Espèces à la livraison',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MtnMomo => 'warning',
            self::MoovMoney => 'info',
            self::Especes => 'gray',
        };
    }
}
