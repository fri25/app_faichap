<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut réel d'un paiement.
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnAttente = 'en_attente';
    case EnVerification = 'en_verification';
    case Reussi = 'reussi';
    case Echoue = 'echoue';
    case Rembourse = 'rembourse';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::EnVerification => 'En vérification',
            self::Reussi => 'Réussi',
            self::Echoue => 'Échoué',
            self::Rembourse => 'Remboursé',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'warning',
            self::EnVerification => 'info',
            self::Reussi => 'success',
            self::Echoue => 'danger',
            self::Rembourse => 'gray',
        };
    }
}
