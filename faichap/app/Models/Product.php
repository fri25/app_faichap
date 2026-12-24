<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
            'compare_at_price' => 'integer',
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
        $this->addMediaCollection('photo')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Versions WebP : « webp » pour la page produit, « thumb » pour les listes (connexions lentes).
        $this->addMediaConversion('webp')->format('webp')->width(800)->quality(80)->nonQueued();
        $this->addMediaConversion('thumb')->format('webp')->width(320)->quality(75)->nonQueued();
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
            && $this->partner !== null
            && $this->partner->isOpenNow();
    }

    /* ===================== Prix affichés ===================== */

    /** Vente flash en cours sur ce produit (null sinon). À précharger avec with('runningFlashSale'). */
    public function runningFlashSale(): HasOne
    {
        return $this->hasOne(FlashSale::class)->running()->orderBy('flash_price');
    }

    public function flashSales(): HasMany
    {
        return $this->hasMany(FlashSale::class);
    }

    /** Prix payé par le client maintenant : prix flash si une vente est en cours, sinon prix public. */
    public function priceNow(): int
    {
        $flash = $this->runningFlashSale;

        return $flash && $flash->flash_price < $this->public_price ? $flash->flash_price : $this->public_price;
    }

    /** Prix barré à afficher : prix public pendant une vente flash, sinon l'ancien prix du « deal ». */
    public function strikePrice(): ?int
    {
        if ($this->priceNow() < $this->public_price) {
            return $this->public_price;
        }

        return $this->compare_at_price && $this->compare_at_price > $this->public_price ? $this->compare_at_price : null;
    }

    public function discountPercent(): ?int
    {
        $strike = $this->strikePrice();

        return $strike ? (int) round(100 - $this->priceNow() * 100 / $strike) : null;
    }

    public function isOnFlashSale(): bool
    {
        return $this->priceNow() < $this->public_price;
    }

    public function cuisineCategory(): BelongsTo
    {
        return $this->belongsTo(CuisineCategory::class);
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
