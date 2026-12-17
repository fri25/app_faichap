<?php

namespace App\Models;

use App\Enums\DeliveryStopStatus;
use App\Enums\DeliveryStopType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Étape ordonnée d'une course : retrait chez un partenaire ou livraison. */
class DeliveryStop extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => DeliveryStopType::class,
            'status' => DeliveryStopStatus::class,
            'completed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }
}
