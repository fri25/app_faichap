<?php

namespace App\Events;

use App\Models\Delivery;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un livreur s’est déclaré indisponible pour une course. */
class CourierDeclined
{
    use Dispatchable, SerializesModels;

    public function __construct(public Delivery $delivery) {}
}
