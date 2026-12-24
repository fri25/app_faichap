<?php

namespace App\Events;

use App\Models\Delivery;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Une course manuelle a été créée par FaiChap. */
class ManualDeliveryCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Delivery $delivery) {}
}
