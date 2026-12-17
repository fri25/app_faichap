<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Lien de suivi sans inscription : faichap.bj/suivi/{token}. */
class TrackingLink extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'last_viewed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Jeton aléatoire long, non devinable (section 4.4).
        static::creating(fn (self $l) => $l->token ??= Str::random(48));
    }

    public function getUrlAttribute(): string
    {
        return route('suivi', $this->token);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
