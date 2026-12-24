<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;

/** Espèces à la livraison : le livreur encaisse, le paiement est enregistré à la livraison (DeliveryWorkflow). */
class CashOnDeliveryGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'cash';
    }

    public function initiate(Order $order): ?Payment
    {
        return null;
    }

    public function instructions(Order $order, ?Payment $payment): ?array
    {
        return [
            'title' => 'Paiement à la livraison',
            'lines' => [sprintf('Préparez %s FCFA pour le livreur.', number_format($order->total, 0, ',', ' '))],
            'needs_reference' => false,
        ];
    }
}
