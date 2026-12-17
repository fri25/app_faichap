<?php

namespace App\Models;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\OrderSource;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** Course : liée à une commande, ou créée manuellement (téléphone, WhatsApp). */
class Delivery extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'service_type' => ServiceType::class,
            'status' => DeliveryStatus::class,
            'courier_acceptance' => CourierAcceptance::class,
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'departed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'courier_id', 'courier_acceptance', 'price'])->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function isManual(): bool
    {
        return $this->order_id === null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(DeliveryStop::class)->orderBy('sequence');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function earning(): HasOne
    {
        return $this->hasOne(CourierEarning::class);
    }

    public function trackingLink(): HasOne
    {
        return $this->hasOne(TrackingLink::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
