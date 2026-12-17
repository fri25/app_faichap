<?php

namespace App\Events;

use App\Models\SubOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un partenaire n’a pas répondu dans le délai configuré. */
class PartnerResponseOverdue
{
    use Dispatchable, SerializesModels;

    public function __construct(public SubOrder $subOrder) {}
}
