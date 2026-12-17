<?php

namespace App\Events;

use App\Models\Delivery;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un livreur a été affecté à une course. */
class CourierAssigned
{
    use Dispatchable, SerializesModels;

    public function __construct(public Delivery $delivery) {}
}
