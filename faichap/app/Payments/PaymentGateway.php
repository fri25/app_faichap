<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * Couche d'abstraction des paiements (section 6) : une implémentation par prestataire.
 * Règle commune : une commande n'est « payée » qu'après confirmation réelle (webhook ou validation FaiChap).
 */
interface PaymentGateway
{
    /** Identifiant enregistré dans payments.gateway. */
    public function key(): string;

    /** Démarre le paiement d'une commande ; null si rien n'est encaissé avant la livraison. */
    public function initiate(Order $order): ?Payment;

    /**
     * Instructions à afficher au client (texte, numéro, montant…), null si aucune.
     *
     * @return array{title:string, lines:list<string>, needs_reference:bool}|null
     */
    public function instructions(Order $order, ?Payment $payment): ?array;
}
