<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut de traitement d'un incident.
 */
enum IncidentStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case Ouvert = 'ouvert';
    case EnCours = 'en_cours';
    case Resolu = 'resolu';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ouvert => 'Ouvert',
            self::EnCours => 'En cours de traitement',
            self::Resolu => 'Résolu',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ouvert => 'danger',
            self::EnCours => 'warning',
            self::Resolu => 'success',
        };
    }
}
