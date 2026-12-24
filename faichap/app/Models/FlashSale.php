<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** Vente flash : prix réduit sur une période, dans la limite du stock. */
class FlashSale extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'flash_price' => 'integer',
            'stock' => 'integer',
            'sold' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['flash_price', 'stock', 'starts_at', 'ends_at', 'is_active'])->logOnlyDirty();
    }

    /** Ventes en cours : actives, dans la période, avec du stock. */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->whereColumn('sold', '<', 'stock');
    }

    public function remaining(): int
    {
        return max(0, $this->stock - $this->sold);
    }

    public function isRunning(): bool
    {
        return $this->is_active && $this->starts_at->isPast() && $this->ends_at->isFuture() && $this->remaining() > 0;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
