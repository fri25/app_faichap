<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\PricingRule;

/**
 * Calcul des frais de livraison (section 4.1).
 *
 * frais = tarif de base
 *       + supplément × (points de retrait − 1)     ← jamais multiplié par le nombre de restaurants
 *       + supplément de la zone de destination
 *       + tarif/km au-delà des km inclus (facultatif)
 *
 * Toutes les valeurs viennent de la règle active, modifiable depuis l'admin.
 */
class DeliveryFeeCalculator
{
    /** @return array{base:int, extra_pickups:int, zone:int, distance:int, total:int} */
    public function breakdown(int $pickupCount, ?DeliveryZone $zone = null, ?float $distanceKm = null): array
    {
        $rule = PricingRule::current();

        if ($rule === null || $pickupCount < 1) {
            return ['base' => 0, 'extra_pickups' => 0, 'zone' => 0, 'distance' => 0, 'total' => 0];
        }

        $base = (int) $rule->base_fee;
        $extra = max(0, $pickupCount - 1) * (int) $rule->extra_pickup_fee;
        $zoneFee = (int) ($zone?->supplement ?? 0);
        $distance = 0;

        if ($rule->per_km_fee && $distanceKm !== null) {
            $billableKm = max(0, $distanceKm - (float) ($rule->included_km ?? 0));
            $distance = (int) round(ceil($billableKm) * $rule->per_km_fee);
        }

        return [
            'base' => $base,
            'extra_pickups' => $extra,
            'zone' => $zoneFee,
            'distance' => $distance,
            'total' => $base + $extra + $zoneFee + $distance,
        ];
    }

    public function calculate(int $pickupCount, ?DeliveryZone $zone = null, ?float $distanceKm = null): int
    {
        return $this->breakdown($pickupCount, $zone, $distanceKm)['total'];
    }
}
