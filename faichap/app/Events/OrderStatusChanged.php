<?php

namespace App\Events;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Le statut global d'une commande a changé (base des notifications client, section 4.6). */
class OrderStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public ?OrderStatus $from, public OrderStatus $to) {}
}
