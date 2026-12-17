<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Données complémentaires d'un client : 2e numéro, préférences alimentaires, instructions habituelles. */
class CustomerProfile extends Model
{
    protected $guarded = ['id'];

    /** Choix proposés dans le profil (modifiables). */
    public const FOOD_PREFERENCES = [
        'Peu piquant', 'Sans piment', 'Sans porc', 'Végétarien',
        'Appeler avant d’arriver', 'Livraison sans contact',
    ];

    protected function casts(): array
    {
        return [
            'food_preferences' => 'array',
            'preferred_payment_method' => PaymentMethod::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
