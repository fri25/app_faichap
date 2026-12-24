<?php

namespace App\Payments;

use App\Enums\PaymentMethod;

/** Choisit la passerelle de paiement associée à un moyen de paiement (config/faichap.php). */
class PaymentManager
{
    public function for(PaymentMethod $method): PaymentGateway
    {
        $class = config('faichap.payments.gateways.'.$method->value);

        return app($class);
    }
}
