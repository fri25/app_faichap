<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\Setting;

/**
 * Rémunération d'un livreur pour une course (section 4.8).
 * La règle est un réglage de l'admin (clé « courier_earning_rule ») :
 *   {"type": "percent", "value": 70}  → 70 % des frais de livraison (ou du prix d'une course manuelle)
 *   {"type": "fixed",   "value": 400} → 400 FCFA par course
 * Le mode définitif reste à valider avec FaiChap (point n°8 du document).
 */
class CourierEarningCalculator
{
    public const SETTING_KEY = 'courier_earning_rule';

    /** @return array{type:string, value:int} */
    public function rule(): array
    {
        $rule = Setting::get(self::SETTING_KEY, ['type' => 'percent', 'value' => 70]);

        return ['type' => (string) ($rule['type'] ?? 'percent'), 'value' => (int) ($rule['value'] ?? 0)];
    }

    public function calculate(Delivery $delivery): int
    {
        $rule = $this->rule();

        if ($rule['type'] === 'fixed') {
            return $rule['value'];
        }

        $base = $delivery->isManual()
            ? (int) $delivery->price
            : (int) ($delivery->order?->delivery_fee + $delivery->order?->delivery_fee_adjustment);

        return (int) round(max(0, $base) * $rule['value'] / 100);
    }
}
