<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de partenaire. Il donne la couleur du stand (auvent rayé, enseigne) partout sur le site :
 * un client reconnaît une pâtisserie ou un restaurant avant de lire son nom (section 4.10).
 */
enum PartnerType: string implements HasColor, HasLabel
{
    use HasOptions;

    case Restaurant = 'restaurant';
    case Patisserie = 'patisserie';
    case Boissons = 'boissons';
    case Commerce = 'commerce';

    public function getLabel(): string
    {
        return match ($this) {
            self::Restaurant => 'Restaurant',
            self::Patisserie => 'Pâtisserie',
            self::Boissons => 'Boissons',
            self::Commerce => 'Commerce',
        };
    }

    /** Nom du filtre de l'accueil. */
    public function plural(): string
    {
        return $this === self::Boissons ? 'Boissons' : $this->getLabel().'s';
    }

    /** Couleur des rayures du stand, en alternance avec le blanc. */
    public function awning(): string
    {
        return match ($this) {
            self::Restaurant => '#c3161c',
            self::Patisserie => '#2121a3',
            self::Boissons => '#d9730d',
            self::Commerce => '#1c8a4c',
        };
    }

    /** Couleur du badge dans les espaces de gestion : la même que celle du stand. */
    public function getColor(): string
    {
        return match ($this) {
            self::Restaurant => 'danger',
            self::Patisserie => 'primary',
            self::Boissons => 'warning',
            self::Commerce => 'success',
        };
    }
}
