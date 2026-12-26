<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** Commande globale d'un client, découpée en une sous-commande par restaurant. */
class Order extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'payment_status', 'delivery_fee_adjustment', 'cancel_reason'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }

    /** Frais de livraison facturés (après ajustement et remise). */
    public function getDeliveryChargeAttribute(): int
    {
        return max(0, $this->delivery_fee + $this->delivery_fee_adjustment - $this->discount_delivery);
    }

    /** Recalcule le total à partir des montants figés. */
    public function recomputeTotal(): void
    {
        $this->total = max(0, $this->products_total - $this->discount_products) + $this->delivery_charge + $this->service_fee;
    }

    /** Trop-perçu à rendre au client : commande annulée, ou restaurant retiré après le paiement. */
    public function refundDue(): int
    {
        $this->loadMissing('payments.refunds');
        $kept = $this->payments->where('status', PaymentStatus::Reussi)
            ->sum(fn (Payment $payment) => $payment->amount - $payment->refunds->sum('amount'));

        return max(0, (int) $kept - ($this->status === OrderStatus::Annulee ? 0 : $this->total));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function trackingLink(): HasOne
    {
        return $this->hasOne(TrackingLink::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
