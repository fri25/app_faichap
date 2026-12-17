<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de service d'une course.
 */
enum ServiceType: string implements HasColor, HasLabel
{
    use HasOptions;

    case Repas = 'repas';
    case Boissons = 'boissons';
    case ProduitsCommerces = 'produits_commerces';
    case CoursesAlimentaires = 'courses_alimentaires';
    case Colis = 'colis';
    case Documents = 'documents';
    case CoursesPersonnelles = 'courses_personnelles';

    public function getLabel(): string
    {
        return match ($this) {
            self::Repas => 'Livraison de repas',
            self::Boissons => 'Livraison de boissons',
            self::ProduitsCommerces => 'Livraison de produits de commerces',
            self::CoursesAlimentaires => 'Courses alimentaires et achats en boutique',
            self::Colis => 'Récupération et livraison de colis',
            self::Documents => 'Livraison de documents',
            self::CoursesPersonnelles => 'Courses personnelles et demandes spécifiques',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Repas => 'primary',
            self::Boissons => 'primary',
            self::ProduitsCommerces => 'primary',
            self::CoursesAlimentaires => 'info',
            self::Colis => 'info',
            self::Documents => 'info',
            self::CoursesPersonnelles => 'gray',
        };
    }
}
