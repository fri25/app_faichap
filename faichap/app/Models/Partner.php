<?php

namespace App\Models;

use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Restaurant ou commerce partenaire. */
class Partner extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'status' => PartnerStatus::class,
            'opening_hours' => 'array',
            'is_open' => 'boolean',
            'validated_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'status', 'type', 'private_phone', 'is_open'])->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        $this->addMediaCollection('cover')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Versions WebP affichées sur le site (plus légères que les originaux).
        $this->addMediaConversion('webp')->format('webp')->width(1600)->quality(80)->performOnCollections('cover')->nonQueued();
        $this->addMediaConversion('logo')->format('webp')->width(256)->quality(85)->performOnCollections('logo')->nonQueued();
    }

    /** Partenaires visibles par les clients. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PartnerStatus::Actif);
    }

    /**
     * Ouvert en ce moment : pas de fermeture temporaire, et dans les horaires du jour s'ils sont renseignés.
     * opening_hours : { "1": {"open": "10:00", "close": "22:00"}, … } (1 = lundi).
     */
    public function isOpenNow(?CarbonInterface $at = null): bool
    {
        if (! $this->is_open || $this->status !== PartnerStatus::Actif) {
            return false;
        }

        $at ??= now();
        $today = $this->opening_hours[(string) $at->dayOfWeekIso] ?? $this->opening_hours[$at->dayOfWeekIso] ?? null;

        if (empty($this->opening_hours)) {
            return true;
        }

        if (! is_array($today) || empty($today['open']) || empty($today['close'])) {
            return false; // jour de fermeture
        }

        $time = $at->format('H:i');

        return $time >= $today['open'] && $time < $today['close'];
    }

    /** Horaires du jour, pour l'affichage. */
    public function todayHours(): ?string
    {
        $today = $this->opening_hours[(string) now()->dayOfWeekIso] ?? null;

        return is_array($today) && ! empty($today['open']) ? $today['open'].' – '.$today['close'] : null;
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ProductCategory::class)->orderBy('sort');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(PartnerSettlement::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
