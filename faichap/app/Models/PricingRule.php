<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Règle de calcul des frais de livraison (une seule active à la fois). */
class PricingRule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'effective_from' => 'datetime'];
    }

    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('effective_from')->first();
    }

    protected static function booted(): void
    {
        // Activer une règle désactive les autres.
        static::saved(function (self $rule) {
            if ($rule->is_active) {
                static::whereKeyNot($rule->getKey())->where('is_active', true)->update(['is_active' => false]);
            }
        });
    }
}
