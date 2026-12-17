<?php

namespace App\Events;

use App\Models\SubOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un restaurant a refusé sa sous-commande. */
class SubOrderRefused
{
    use Dispatchable, SerializesModels;

    public function __construct(public SubOrder $subOrder) {}
}
