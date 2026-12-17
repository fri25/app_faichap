<?php

namespace App\Events;

use App\Models\Incident;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un livreur a signalé un incident. */
class IncidentReported
{
    use Dispatchable, SerializesModels;

    public function __construct(public Incident $incident) {}
}
