<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type d'incident signalé par un livreur.
 */
enum IncidentType: string implements HasColor, HasLabel
{
    use HasOptions;

    case ClientInjoignable = 'client_injoignable';
    case AdresseIntrouvable = 'adresse_introuvable';
    case ProduitManquantAbime = 'produit_manquant_abime';
    case PanneAccident = 'panne_accident';
    case Autre = 'autre';

    public function getLabel(): string
    {
        return match ($this) {
            self::ClientInjoignable => 'Client injoignable',
            self::AdresseIntrouvable => 'Adresse introuvable',
            self::ProduitManquantAbime => 'Produit manquant ou abîmé',
            self::PanneAccident => 'Panne / accident',
            self::Autre => 'Autre',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ClientInjoignable => 'warning',
            self::AdresseIntrouvable => 'warning',
            self::ProduitManquantAbime => 'danger',
            self::PanneAccident => 'danger',
            self::Autre => 'gray',
        };
    }
}
