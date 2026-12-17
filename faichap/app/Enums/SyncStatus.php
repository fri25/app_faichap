<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'un échange avec l'outil de gestion existant.
 */
enum SyncStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnAttente = 'en_attente';
    case Succes = 'succes';
    case Echec = 'echec';
    case Doublon = 'doublon';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Succes => 'Synchronisée',
            self::Echec => 'Échec',
            self::Doublon => 'Doublon évité',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnAttente => 'gray',
            self::Succes => 'success',
            self::Echec => 'danger',
            self::Doublon => 'info',
        };
    }
}
