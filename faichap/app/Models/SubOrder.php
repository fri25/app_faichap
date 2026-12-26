<?php

namespace App\Models;

use App\Enums\SubOrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Partie d'une commande qui concerne un seul restaurant. */
class SubOrder extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SubOrderStatus::class,
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'refused_at' => 'datetime',
        ];
    }

    /** Commandes à traiter par le restaurant : ni remises au livreur, ni refusées, ni annulées par FaiChap. */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status', [SubOrderStatus::Recuperee, SubOrderStatus::Refusee])
            ->whereHas('order', fn (Builder $q) => $q->whereNull('cancelled_at'));
    }

    /** Commandes auxquelles le restaurant doit encore répondre. */
    public function scopeAwaitingAnswer(Builder $query): Builder
    {
        return $query->inProgress()->where('status', SubOrderStatus::EnAttente);
    }

    public function isCancelled(): bool
    {
        return $this->order->cancelled_at !== null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
