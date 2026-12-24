<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Le paiement d’une commande a été rejeté (transaction introuvable). */
class PaymentRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public string $reason) {}
}
