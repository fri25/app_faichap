<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut de la commande globale (calculé à partir des sous-commandes et de la course).
 */
enum OrderStatus: string implements HasColor, HasLabel
{
    use HasOptions;

    case Recue = 'recue';
    case EnAttente = 'en_attente';
    case Confirmee = 'confirmee';
    case EnPreparation = 'en_preparation';
    case LivreurAffecte = 'livreur_affecte';
    case ProduitsRecuperes = 'produits_recuperes';
    case EnLivraison = 'en_livraison';
    case Terminee = 'terminee';
    case Annulee = 'annulee';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recue => 'Commande reçue',
            self::EnAttente => 'En attente de confirmation',
            self::Confirmee => 'Commande confirmée',
            self::EnPreparation => 'Préparation en cours',
            self::LivreurAffecte => 'Livreur affecté',
            self::ProduitsRecuperes => 'Produits récupérés',
            self::EnLivraison => 'Livraison en cours',
            self::Terminee => 'Livraison terminée',
            self::Annulee => 'Annulée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recue => 'gray',
            self::EnAttente => 'warning',
            self::Confirmee => 'info',
            self::EnPreparation => 'warning',
            self::LivreurAffecte => 'info',
            self::ProduitsRecuperes => 'info',
            self::EnLivraison => 'primary',
            self::Terminee => 'success',
            self::Annulee => 'danger',
        };
    }
}
