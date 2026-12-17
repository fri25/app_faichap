<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut de livraison d'une notification.
 */
enum NotificationDeliveryStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case EnFile = 'en_file';
    case Envoyee = 'envoyee';
    case Delivree = 'delivree';
    case Lue = 'lue';
    case Echouee = 'echouee';

    public function getLabel(): string
    {
        return match ($this) {
            self::EnFile => 'En file',
            self::Envoyee => 'Envoyée',
            self::Delivree => 'Délivrée',
            self::Lue => 'Lue',
            self::Echouee => 'Échouée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::EnFile => 'gray',
            self::Envoyee => 'info',
            self::Delivree => 'success',
            self::Lue => 'success',
            self::Echouee => 'danger',
        };
    }
}
