<?php

namespace App\Models;

use App\Enums\EarningStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rémunération d'un livreur pour une course livrée (montant figé). */
class CourierEarning extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => EarningStatus::class, 'rule' => 'array', 'paid_at' => 'datetime'];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
