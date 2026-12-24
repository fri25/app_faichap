<?php

namespace Database\Seeders;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopStatus;
use App\Enums\DeliveryStopType;
use App\Enums\OrderSource;
use App\Enums\PartnerStatus;
use App\Enums\PartnerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Events\CourierAssigned;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Models\Courier;
use App\Models\CuisineCategory;
use App\Models\CustomerProfile;
use App\Models\Delivery;
use App\Models\DeliveryZone;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use App\Services\DeliveryFeeCalculator;
use App\Services\OrderStatusResolver;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Données de démonstration (fictives) reprises de la maquette.
 * Mot de passe de tous les comptes de démo : « password ».
 */
class DemoSeeder extends Seeder
{
    /** @var array<int, Partner> */
    private array $partners = [];

    /** @var array<int, Product> */
    private array $products = [];

    /** @var array<int, Courier> */
    private array $couriers = [];

    private int $seq = 1040;

    public function run(): void
    {
        $this->staff();
        $this->partners();
        $this->merchandising();
        $this->couriers();
        $this->customers();

        // Données fictives : aucune notification (WhatsApp, SMS, push) ne doit partir.
        Event::fakeFor(fn () => $this->orders(), [
            OrderStatusChanged::class,
            OrderPlaced::class,
            CourierAssigned::class,
        ]);
    }

    private function user(string $name, string $phone, string $role, array $extra = []): User
    {
        $user = User::updateOrCreate(['phone' => $phone], array_merge([
            'name' => $name,
            'password' => 'password',
            'phone_verified_at' => now(),
            'is_active' => true,
        ], $extra));
        $user->syncRoles([$role]);

        return $user;
    }

    private function staff(): void
    {
        $this->user('Moses', '0190000000', Roles::SUPER_ADMIN, ['email' => 'admin@faichap.test']);
        $this->user('Aïcha D.', '0163000001', Roles::OPERATIONS, ['email' => 'operations@faichap.test']);
        $this->user('Gilles H.', '0163000002', Roles::COMMERCIAL, ['email' => 'commercial@faichap.test']);
        $this->user('Mireille Z.', '0163000003', Roles::COMPTABLE, ['email' => 'compta@faichap.test']);
    }

    private function partners(): void
    {
        $zones = DeliveryZone::pluck('id', 'name');
        $list = [
            1 => ['jojo', 'Jojo Grill', 'Chawarma & grillades', 'restaurant', 'Ourbouga', '10:00', '22:00', true, 20, 'actif', 'Grillades au feu de bois et chawarmas généreux, préparés à la commande.'],
            2 => ['ib', 'IB Restaurant', 'Cuisine béninoise', 'restaurant', 'Bérécingou', '09:00', '21:30', true, 25, 'actif', 'Les grands classiques de la cuisine béninoise, cuisinés maison.'],
            3 => ['nadine', 'Chez Tata Nadine', 'Plats locaux', 'restaurant', 'Kantaborifa', '08:00', '20:00', true, 20, 'actif', 'Akassa, haricot, pâtes et sauces comme à la maison.'],
            4 => ['ola', 'Ola Food', 'Fast-food & chawarma', 'restaurant', 'Winkè', '11:00', '23:00', true, 15, 'actif', 'Burgers, sandwichs et chawarmas pour tous les appétits.'],
            5 => ['bissap', 'Fraîcheur Bissap', 'Jus & boissons', 'restaurant', 'Ourbouga', '08:00', '20:00', true, 5, 'actif', 'Jus naturels pressés chaque matin.'],
            6 => ['superette', 'Supérette du Carrefour', 'Commerce — courses', 'commerce', 'Kantaborifa', '07:30', '21:00', true, 10, 'actif', 'Produits d’épicerie et de première nécessité.'],
            7 => ['douceurs', 'Douceurs de Natiti', 'Pâtisserie & desserts', 'restaurant', 'Winkè', '09:00', '19:00', false, 15, 'actif', 'Beignets, gâteaux et desserts frais.'],
            9 => ['pizza-atacora', 'Pizza Atacora', 'Pizzas au four', 'restaurant', 'Ourbouga', '11:00', '23:00', true, 30, 'actif', 'Pâte préparée chaque jour, cuisson au four à pizza.'],
            10 => ['matin-doux', 'Matin Doux', 'Petit-déjeuner', 'restaurant', 'Bérécingou', '06:30', '14:00', true, 10, 'actif', 'Le petit-déjeuner livré avant le départ au travail.'],
            8 => ['pont', 'Grillades du Pont', 'Grillades', 'restaurant', 'Bérécingou', '17:00', '23:00', true, 25, 'en_validation', 'Demande d’adhésion en cours d’examen.'],
        ];

        foreach ($list as $i => [$slug, $name, $cat, $type, $zone, $open, $close, $isOpen, $prep, $status, $intro]) {
            $hours = collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => ['open' => $open, 'close' => $close]])->all();
            $partner = Partner::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'type' => PartnerType::from($type),
                'status' => PartnerStatus::from($status),
                'category' => $cat,
                'description' => $intro,
                'delivery_zone_id' => $zones[$zone] ?? null,
                'contact_name' => 'Gérant '.$name,
                'private_phone' => sprintf('01610000%02d', $i),
                'opening_hours' => $hours,
                'is_open' => $isOpen,
                'default_prep_minutes' => $prep,
                'validated_at' => $status === 'actif' ? now()->subMonths(2) : null,
            ]);
            $this->partners[$i] = $partner;
            $this->user('Gérant '.$name, sprintf('01660000%02d', $i), Roles::PARTENAIRE, ['partner_id' => $partner->id]);
        }

        // [id, partenaire, nom, rubrique, prix habituel, prix partenaire, prix public, statut, description]
        $products = [
            [1, 1, 'Chawarma poulet', 'Chawarma', 1500, 1400, 1500, 'disponible', 'Poulet mariné, crudités, sauce maison.'],
            [2, 1, 'Chawarma viande', 'Chawarma', 1800, 1650, 1800, 'disponible', 'Viande de bœuf grillée, oignons, sauce piquante.'],
            [3, 1, 'Brochettes de poulet (x5)', 'Grillades', 2000, 1800, 2000, 'disponible', 'Cinq brochettes grillées au feu de bois.'],
            [4, 1, 'Poulet braisé & frites', 'Grillades', 3500, 3200, 3500, 'indisponible', 'Demi-poulet braisé, frites, piment.'],
            [5, 2, 'Riz au gras & poulet', 'Plats', 1500, 1350, 1500, 'disponible', 'Riz parfumé, poulet frit, salade.'],
            [6, 2, 'Igname pilée, sauce arachide', 'Plats', 1200, 1100, 1200, 'disponible', 'Igname pilée onctueuse, sauce arachide.'],
            [7, 2, 'Pâte rouge & poisson', 'Plats', 1500, 1350, 1500, 'disponible', 'Pâte rouge, poisson frit, piment.'],
            [8, 2, 'Ragoût d’igname', 'Plats', 1300, 1180, 1300, 'masque', 'Igname mijotée en sauce tomate.'],
            [9, 3, 'Akassa & sauce', 'Plats', 800, 700, 800, 'disponible', 'Akassa frais, sauce tomate ou gombo.'],
            [10, 3, 'Haricot & gari', 'Plats', 700, 620, 700, 'disponible', 'Haricot cuit à l’huile rouge, gari.'],
            [11, 3, 'Pâte noire, sauce gombo', 'Plats', 1000, 900, 1000, 'disponible', 'Pâte noire et sauce gombo.'],
            [12, 3, 'Attiéké & poisson', 'Plats', 1800, 1600, 1800, 'disponible', 'Attiéké, poisson braisé, oignons.'],
            [13, 4, 'Burger maison', 'Burgers', 2000, 1800, 2000, 'disponible', 'Steak, fromage, crudités, sauce secrète.'],
            [14, 4, 'Chawarma mixte', 'Chawarma', 2000, 1800, 2000, 'disponible', 'Poulet et viande, double sauce.'],
            [15, 4, 'Sandwich poulet', 'Sandwichs', 1200, 1080, 1200, 'disponible', 'Pain frais, poulet pané, salade.'],
            [16, 4, 'Frites', 'Accompagnements', 800, 700, 800, 'disponible', 'Portion de frites croustillantes.'],
            [17, 5, 'Jus de bissap (50 cl)', 'Jus', 500, 420, 500, 'disponible', 'Hibiscus, menthe, sucre de canne.'],
            [18, 5, 'Jus de gingembre (50 cl)', 'Jus', 500, 420, 500, 'disponible', 'Gingembre frais, citron.'],
            [19, 5, 'Jus d’ananas (50 cl)', 'Jus', 600, 500, 600, 'disponible', 'Ananas pressé, sans conservateur.'],
            [20, 5, 'Jus de baobab (50 cl)', 'Jus', 600, 500, 600, 'indisponible', 'Pain de singe, onctueux.'],
            [21, 6, 'Eau minérale 1,5 L', 'Boissons', 500, 430, 500, 'disponible', 'Bouteille d’eau minérale.'],
            [22, 6, 'Riz parfumé 1 kg', 'Épicerie', 900, 820, 900, 'disponible', 'Sachet de riz 1 kg.'],
            [23, 6, 'Huile végétale 1 L', 'Épicerie', 1400, 1280, 1400, 'disponible', 'Bouteille d’huile végétale.'],
            [24, 7, 'Beignets (x6)', 'Desserts', 500, 430, 500, 'disponible', 'Six beignets dorés.'],
            [25, 7, 'Gâteau au chocolat (part)', 'Desserts', 1000, 880, 1000, 'disponible', 'Part généreuse, glaçage chocolat.'],
            [26, 7, 'Salade de fruits', 'Desserts', 1000, 870, 1000, 'disponible', 'Fruits de saison, sirop léger.'],
            [27, 9, 'Pizza margherita', 'Pizzas', 3000, 2700, 3000, 'disponible', 'Tomate, mozzarella, basilic.'],
            [28, 9, 'Pizza reine', 'Pizzas', 3500, 3150, 3500, 'disponible', 'Jambon, champignons, mozzarella.'],
            [29, 9, 'Pizza 4 fromages', 'Pizzas', 4000, 3600, 4000, 'disponible', 'Quatre fromages fondants.'],
            [30, 9, 'Pizza poulet BBQ', 'Pizzas', 4000, 3600, 4000, 'disponible', 'Poulet, oignons, sauce barbecue.'],
            [31, 10, 'Petit-déj complet', 'Petit-déjeuner', 1500, 1350, 1500, 'disponible', 'Omelette, pain, boisson chaude au choix.'],
            [32, 10, 'Bouillie de mil & beignets', 'Petit-déjeuner', 700, 620, 700, 'disponible', 'Bouillie de mil, beignets chauds.'],
            [33, 10, 'Pain-omelette', 'Petit-déjeuner', 600, 530, 600, 'disponible', 'Pain frais, omelette, oignons.'],
            [34, 10, 'Crêpes au miel (x3)', 'Petit-déjeuner', 800, 700, 800, 'disponible', 'Trois crêpes tièdes, miel.'],
            [35, 10, 'Café au lait', 'Boissons chaudes', 400, 340, 400, 'disponible', 'Café chaud, lait.'],
        ];

        foreach ($products as $sort => [$id, $pid, $name, $cat, $usual, $partnerPrice, $public, $st, $desc]) {
            $partner = $this->partners[$pid];
            $category = $partner->categories()->firstOrCreate(['name' => $cat], ['sort' => $sort]);
            $this->products[$id] = Product::updateOrCreate(
                ['partner_id' => $partner->id, 'slug' => Str::slug($name)],
                [
                    'product_category_id' => $category->id,
                    'name' => $name,
                    'description' => $desc,
                    'usual_price' => $usual,
                    'partner_price' => $partnerPrice,
                    'public_price' => $public,
                    'status' => ProductStatus::from($st),
                    'sort' => $sort,
                ]
            );
        }
    }

    /** Catégories de l'accueil, prix barrés et ventes flash de la maquette. */
    private function merchandising(): void
    {
        $categories = CuisineCategory::pluck('id', 'slug');
        $map = [
            'grill' => [1, 2, 3, 4, 14], 'local' => [5, 6, 7, 8, 9, 10, 11, 12], 'fast' => [13, 15, 16],
            'jus' => [17, 18, 19, 20], 'courses' => [21, 22, 23], 'dessert' => [24, 25, 26],
            'pizza' => [27, 28, 29, 30], 'petitdej' => [31, 32, 33, 34, 35],
        ];
        foreach ($map as $slug => $ids) {
            foreach ($ids as $id) {
                $this->products[$id]->update(['cuisine_category_id' => $categories[$slug] ?? null]);
            }
        }

        // « Les meilleurs deals » : ancien prix barré.
        foreach ([7 => 1700, 11 => 1200, 12 => 2000, 14 => 2300, 19 => 700, 23 => 1500, 25 => 1200, 27 => 3500] as $id => $old) {
            $this->products[$id]->update(['compare_at_price' => $old]);
        }

        // « Ventes Flash » : 8 heures à partir du chargement des données.
        foreach ([1 => [1200, 14], 13 => [1600, 9], 5 => [1100, 20], 28 => [2800, 8], 17 => [350, 30], 31 => [1200, 12]] as $id => [$price, $stock]) {
            FlashSale::create([
                'product_id' => $this->products[$id]->id,
                'flash_price' => $price,
                'stock' => $stock,
                'starts_at' => now()->subMinute(),
                'ends_at' => now()->addHours(8),
            ]);
        }
    }

    private function couriers(): void
    {
        foreach ([[1, 'Koffi A.', true, true], [2, 'Rachidi B.', true, false], [3, 'Daniel M.', true, true], [4, 'Séraphin T.', false, false]] as [$i, $name, $active, $available]) {
            $user = $this->user($name, sprintf('01620000%02d', 10 + $i), Roles::LIVREUR);
            $this->couriers[$i] = Courier::updateOrCreate(['user_id' => $user->id], [
                'vehicle' => 'Moto',
                'is_active' => $active,
                'is_available' => $available,
            ]);
        }
    }

    private function customers(): void
    {
        $awa = User::updateOrCreate(['phone' => '0164000001'], ['name' => 'Awa K.', 'phone_verified_at' => now()]);
        CustomerProfile::updateOrCreate(['user_id' => $awa->id], [
            'second_phone' => '0164000101',
            'food_preferences' => ['Peu piquant', 'Appeler avant d’arriver'],
            'delivery_instructions' => 'Portail bleu, appelez en arrivant.',
            'preferred_payment_method' => PaymentMethod::MtnMomo,
        ]);
        $awa->addresses()->firstOrCreate(['label' => 'Domicile'], [
            'delivery_zone_id' => DeliveryZone::where('name', 'Ourbouga')->value('id'),
            'landmark' => 'Près de la pharmacie',
            'is_default' => true,
        ]);
    }

    /** Quelques commandes à différents stades, pour peupler les tableaux de bord. */
    private function orders(): void
    {
        if (Order::exists()) {
            return;
        }

        $this->order('Awa K.', 'Ourbouga', [[1, 2], [17, 2]], 35, [1 => 'prete', 5 => 'en_preparation'], courier: 1);
        $this->order('Ibrahim S.', 'Winkè', [[13, 1], [16, 1]], 20, [4 => 'en_preparation'], method: 'especes');
        $this->order('Nadège A.', 'Kantaborifa', [[9, 2], [24, 1]], 8, [3 => 'en_attente', 7 => 'acceptee'], method: 'moov_money');
        $this->order('Marius T.', 'Bérécingou', [[5, 3]], 3, [], method: 'especes');
        $this->order('Clarisse D.', 'Ourbouga', [[2, 1], [19, 1], [25, 1]], 55, null, courier: 2, stage: 'en_livraison');
        $this->order('Gaston H.', 'Kantaborifa', [[10, 2], [11, 1]], 150, null, courier: 3, stage: 'livree', method: 'especes');
        $this->order('Fabrice O.', 'Winkè', [[14, 2], [16, 2]], 230, null, courier: 1, stage: 'livree', method: 'moov_money');

        $this->manual('Mme Bio', '0165000021', OrderSource::Whatsapp, ServiceType::Colis, 'Gare routière de Natitingou', 'Quartier Winkè, près du marché', 'Colis de 5 kg à récupérer au guichet', 1500, 40, courier: 3);
        $this->manual('M. Adjovi', '0165000022', OrderSource::Telephone, ServiceType::Documents, 'Mairie de Natitingou', 'Quartier Bérécingou', 'Dossier administratif', 1000, 260, courier: 1, delivered: true);
    }

    /**
     * @param  list<array{int,int}>  $items  [id produit, quantité]
     * @param  array<int,string>|null  $subStatus  statut par partenaire (id maquette) ; null = tout récupéré
     */
    private function order(string $client, string $zoneName, array $items, int $minutesAgo, ?array $subStatus, ?int $courier = null, string $stage = '', string $method = 'mtn_momo'): void
    {
        $zone = DeliveryZone::where('name', $zoneName)->first();
        $created = now()->subMinutes($minutesAgo);
        $paymentMethod = PaymentMethod::from($method);
        $delivered = $stage === 'livree';

        $order = Order::create([
            'reference' => 'FC-'.(++$this->seq),
            'source' => OrderSource::Site,
            'customer_name' => $client,
            'customer_phone' => '0164'.str_pad((string) $this->seq, 6, '0', STR_PAD_LEFT),
            'delivery_zone_id' => $zone?->id,
            'zone_name' => $zone?->name,
            'landmark' => 'Près du marché',
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentMethod === PaymentMethod::Especes && ! $delivered ? PaymentStatus::EnAttente : PaymentStatus::Reussi,
            'confirmed_at' => $created,
            'delivered_at' => $delivered ? $created->copy()->addMinutes(40) : null,
            'created_at' => $created,
            'updated_at' => $created,
        ]);

        $byPartner = collect($items)->groupBy(fn ($i) => $this->products[$i[0]]->partner_id);
        $productsTotal = 0;
        foreach ($byPartner as $partnerId => $lines) {
            $mockId = array_search($partnerId, array_map(fn ($p) => $p->id, $this->partners), true);
            $status = $subStatus === null ? SubOrderStatus::Recuperee : SubOrderStatus::from($subStatus[$mockId] ?? 'en_attente');
            $sub = $order->subOrders()->create([
                'partner_id' => $partnerId,
                'status' => $status,
                'prep_minutes' => $status !== SubOrderStatus::EnAttente ? 20 : null,
                'accepted_at' => $status !== SubOrderStatus::EnAttente ? $created->copy()->addMinutes(2) : null,
            ]);
            $public = $partnerTotal = 0;
            foreach ($lines as [$pid, $qty]) {
                $p = $this->products[$pid];
                $sub->items()->create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'quantity' => $qty,
                    'usual_price' => $p->usual_price,
                    'partner_price' => $p->partner_price,
                    'public_price' => $p->public_price,
                    'margin' => $p->margin,
                ]);
                $public += $p->public_price * $qty;
                $partnerTotal += $p->partner_price * $qty;
            }
            $sub->update(['subtotal_public' => $public, 'subtotal_partner' => $partnerTotal]);
            $productsTotal += $public;
        }

        $order->products_total = $productsTotal;
        $order->delivery_fee = app(DeliveryFeeCalculator::class)->calculate($byPartner->count(), $zone);
        $order->recomputeTotal();
        $order->save();

        $deliveryStatus = match (true) {
            $delivered => DeliveryStatus::Livree,
            $stage === 'en_livraison' => DeliveryStatus::EnLivraison,
            $courier !== null => DeliveryStatus::Affectee,
            default => DeliveryStatus::AAffecter,
        };
        $delivery = Delivery::create([
            'reference' => 'CRS-'.$this->seq,
            'order_id' => $order->id,
            'source' => OrderSource::Site,
            'service_type' => ServiceType::Repas,
            'status' => $deliveryStatus,
            'courier_id' => $courier ? $this->couriers[$courier]->id : null,
            'courier_acceptance' => $courier ? CourierAcceptance::Acceptee : null,
            'assigned_at' => $courier ? $created->copy()->addMinutes(5) : null,
            'accepted_at' => $courier ? $created->copy()->addMinutes(6) : null,
            'customer_name' => $client,
            'customer_phone' => $order->customer_phone,
            'amount_to_collect' => $paymentMethod === PaymentMethod::Especes ? $order->total : 0,
            'delivered_at' => $order->delivered_at,
        ]);
        $seq = 0;
        foreach ($order->subOrders as $sub) {
            $delivery->stops()->create([
                'sequence' => ++$seq,
                'type' => DeliveryStopType::Retrait,
                'status' => $sub->status === SubOrderStatus::Recuperee ? DeliveryStopStatus::Faite : DeliveryStopStatus::EnAttente,
                'sub_order_id' => $sub->id,
                'partner_id' => $sub->partner_id,
                'address' => $sub->partner->name,
            ]);
        }
        $delivery->stops()->create([
            'sequence' => ++$seq,
            'type' => DeliveryStopType::Livraison,
            'status' => $delivered ? DeliveryStopStatus::Faite : DeliveryStopStatus::EnAttente,
            'address' => $zoneName.' — Près du marché',
        ]);
        $order->trackingLink()->create(['delivery_id' => $delivery->id]);

        if ($order->payment_status === PaymentStatus::Reussi) {
            $order->payments()->create([
                'gateway' => $paymentMethod === PaymentMethod::Especes ? 'cash' : 'demo',
                'method' => $paymentMethod,
                'amount' => $order->total,
                'status' => PaymentStatus::Reussi,
                'provider_reference' => 'DEMO-'.$this->seq,
                'idempotency_key' => 'demo-'.$order->reference,
                'confirmed_at' => $created->copy()->addMinute(),
            ]);
        }

        app(OrderStatusResolver::class)->refresh($order->fresh());
    }

    private function manual(string $client, string $phone, OrderSource $source, ServiceType $type, string $pickup, string $dest, string $desc, int $price, int $minutesAgo, int $courier, bool $delivered = false): void
    {
        $created = now()->subMinutes($minutesAgo);
        $delivery = Delivery::create([
            'reference' => 'CRS-M'.(++$this->seq),
            'source' => $source,
            'service_type' => $type,
            'status' => $delivered ? DeliveryStatus::Livree : DeliveryStatus::Affectee,
            'courier_id' => $this->couriers[$courier]->id,
            'courier_acceptance' => CourierAcceptance::Acceptee,
            'assigned_at' => $created,
            'accepted_at' => $created->copy()->addMinutes(2),
            'customer_name' => $client,
            'customer_phone' => $phone,
            'pickup_location' => $pickup,
            'destination' => $dest,
            'package_description' => $desc,
            'price' => $price,
            'amount_to_collect' => $price,
            'created_by' => User::where('phone', '0163000001')->value('id'),
            'delivered_at' => $delivered ? $created->copy()->addMinutes(45) : null,
            'created_at' => $created,
        ]);
        $delivery->stops()->create(['sequence' => 1, 'type' => DeliveryStopType::Retrait, 'status' => $delivered ? DeliveryStopStatus::Faite : DeliveryStopStatus::EnAttente, 'address' => $pickup]);
        $delivery->stops()->create(['sequence' => 2, 'type' => DeliveryStopType::Livraison, 'status' => $delivered ? DeliveryStopStatus::Faite : DeliveryStopStatus::EnAttente, 'address' => $dest]);
        $delivery->trackingLink()->create();
    }
}
