<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use App\Models\PricingRule;
use App\Models\Setting;
use App\Models\TermsVersion;
use App\Services\CourierEarningCalculator;
use Illuminate\Database\Seeder;

/**
 * Paramètres initiaux de la plateforme.
 * Les valeurs sont celles de la maquette : elles restent à confirmer avec FaiChap
 * (points n°5, 6 et 8 du document technique).
 */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Ourbouga', 0], ['Bérécingou', 100], ['Kantaborifa', 100], ['Winkè', 200]] as $i => [$name, $sup]) {
            DeliveryZone::updateOrCreate(['name' => $name], ['supplement' => $sup, 'is_active' => true, 'sort' => $i]);
        }

        PricingRule::updateOrCreate(['name' => 'Tarif de lancement'], [
            'base_fee' => 500,
            'extra_pickup_fee' => 200,
            'is_active' => true,
            'effective_from' => now(),
        ]);

        Setting::put('partner_response_minutes', 10, 'Délai de réponse attendu d’un partenaire avant alerte (minutes)');
        Setting::put(CourierEarningCalculator::SETTING_KEY, ['type' => 'percent', 'value' => 70], 'Règle de rémunération des livreurs (à confirmer)');
        Setting::put('contact', ['phone' => '01 92 92 92 02', 'whatsapp' => '2290192929202'], 'Coordonnées de contact FaiChap');

        TermsVersion::updateOrCreate(['version' => 'v1.0'], [
            'content' => 'Texte provisoire. Le texte juridique définitif sera fourni par FaiChap : commandes multi-restaurants, frais de livraison, paiement, annulation, protection des données personnelles.',
            'is_current' => true,
            'published_at' => now(),
        ]);
    }
}
