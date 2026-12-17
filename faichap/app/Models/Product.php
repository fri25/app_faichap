<?php

namespace App\Models;

use App\Enums\PartnerStatus;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Produit du catalogue, avec trois prix (section 3.2) :
 * prix habituel (boutique), prix partenaire (négocié), prix public (fixé par FaiChap).
 */
class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    protected $guarded = ['id'];

    /** Raison du prochain changement de prix, enregistrée dans l'historique. */
    public ?string $priceChangeReason = null;

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'unavailable_until' => 'datetime',
            'usual_price' => 'integer',
            'partner_price' => 'integer',
            'public_price' => 'integer',
            'proposed_partner_price' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            $p->slug ??= Str::slug($p->name);
        });

        // Historique horodaté de chaque modification de prix, avec l'auteur.
        static::created(fn (self $p) => $p->recordPriceHistory(null));
        static::updated(function (self $p) {
            if ($p->wasChanged(['usual_price', 'partner_price', 'public_price'])) {
                $p->recordPriceHistory($p->getPrevious());
            }
        });
    }

    /** @param  array<string, mixed>|null  $previous */
    protected function recordPriceHistory(?array $previous): void
    {
        $this->priceHistory()->create([
            'old_usual_price' => $previous['usual_price'] ?? null,
            'old_partner_price' => $previous['partner_price'] ?? null,
            'old_public_price' => $previous['public_price'] ?? null,
            'new_usual_price' => $this->usual_price,
            'new_partner_price' => $this->partner_price,
            'new_public_price' => $this->public_price,
            'changed_by' => Auth::id(),
            'reason' => $this->priceChangeReason,
        ]);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')->format('webp')->width(800)->nonQueued();
    }

    /** Marge FaiChap par unité. */
    public function getMarginAttribute(): int
    {
        return max(0, $this->public_price - $this->partner_price);
    }

    /** Visible au catalogue (disponible ou indisponible, jamais masqué). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', '!=', ProductStatus::Masque);
    }

    /** Commandable maintenant : disponible, et partenaire actif et ouvert. */
    public function isOrderable(): bool
    {
        return $this->status === ProductStatus::Disponible
            && ($this->unavailable_until === null || $this->unavailable_until->isPast())
            && $this->partner?->status === PartnerStatus::Actif
            && $this->partner->is_open;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class)->latest('created_at')->latest('id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ProductSchedule::class);
    }
}
