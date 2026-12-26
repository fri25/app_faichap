<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Livewire\Client\CartBar;
use App\Livewire\Client\Home;
use App\Livewire\Client\ProductPage;
use App\Livewire\Client\ZonePicker;
use App\Models\CuisineCategory;
use App\Models\DeliveryZone;
use App\Models\Partner;
use App\Models\Product;
use App\Services\Cart\Cart;
use App\Support\ClientContext;
use App\Support\DishPhoto;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Éléments communs de l'espace client : photos d'illustration, barre panier, choix du quartier. */
class ClientDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        $this->seed(DatabaseSeeder::class);
    }

    public function test_illustrations_only_match_the_same_dish_and_files_exist(): void
    {
        $photo = fn (string $name) => DishPhoto::forProduct(new Product(['name' => $name]));

        $this->assertSame('/images/plats/web/schawarma-400.webp', $photo('Chawarma poulet'));
        $this->assertSame('/images/plats/web/telibo-400.webp', $photo('Pâte noire, sauce gombo'));
        $this->assertNull($photo('Riz parfumé 1 kg'));       // produit d'épicerie, pas un plat
        $this->assertNull($photo('Poulet braisé & frites')); // les frites ne sont que l'accompagnement
        $this->assertNull($photo('Compote de mangue'));

        foreach (Product::all() as $product) {
            if ($round = DishPhoto::roundFor($product)) {
                $this->assertFileExists(public_path($round));
            }
            foreach ([false, true] as $large) {
                if ($url = DishPhoto::forProduct($product, $large)) {
                    $this->assertFileExists(public_path($url));
                }
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function stops(): array
    {
        preg_match('/data-etapes="([^"]*)"/', $this->get('/')->assertOk()->getContent(), $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    public function test_tour_stops_at_each_open_restaurant_with_an_orderable_dish(): void
    {
        $stops = collect($this->stops());

        $this->assertGreaterThanOrEqual(3, $stops->count());
        $this->assertSame($stops->count(), $stops->unique('nom')->count()); // un seul arrêt par restaurant
        foreach ($stops as $stop) {
            $product = Product::with('partner')->findOrFail($stop['id']);
            $this->assertTrue($product->isOrderable());
            $this->assertSame(number_format($product->priceNow(), 0, ',', ' ').' F', $stop['prix']);
        }
        $this->assertNotContains('Douceurs de Natiti', $stops->pluck('nom')); // fermé
    }

    public function test_city_stays_populated_at_night_but_nothing_can_be_ordered(): void
    {
        $this->travelTo(now()->setTime(3, 0));

        $stops = collect($this->stops());
        $this->assertNotEmpty($stops);
        $this->assertTrue($stops->every(fn ($s) => $s['commandable'] === false));
    }

    /** La couleur du stand indique le type de partenaire, partout sur le site (section 4.10). */
    public function test_stand_colour_tells_the_type_of_partner(): void
    {
        $colours = array_map(fn (PartnerType $type) => $type->awning(), PartnerType::cases());
        $this->assertSame($colours, array_values(array_unique($colours)));

        Partner::where('slug', 'douceurs')->update(['is_open' => true]);
        $types = Partner::pluck('type', 'name');
        $stops = collect($this->stops());
        foreach ($stops as $stop) {
            $this->assertSame([$types[$stop['nom']]->getLabel(), $types[$stop['nom']]->awning()], [$stop['type'], $stop['toile']]);
        }
        $this->assertCount(4, $stops->take(4)->unique('toile')); // les types alternent dans la ville

        foreach (['jojo' => '#c3161c', 'douceurs' => '#2121a3', 'bissap' => '#d9730d', 'superette' => '#1c8a4c'] as $slug => $colour) {
            $this->assertSame($colour, $this->showcase($slug)['toile']);
        }
    }

    public function test_home_filters_are_the_legend_of_the_stands(): void
    {
        $home = Livewire::test(Home::class)->assertSee(['Restaurants', 'Pâtisseries', 'Boissons', 'Commerces'])->assertDontSee('Boissonss');
        $names = fn () => $home->viewData('partners')->pluck('slug')->all();

        $home->set('type', 'patisserie');
        $this->assertSame(['douceurs'], $names());
        $home->assertSeeHtml('class="auvent" style="--toile: #2121a3"')->assertDontSeeHtml('class="auvent" style="--toile: #c3161c"');
        $home->set('type', 'commerce');
        $this->assertSame(['superette'], $names());
    }

    /** Catégories de l'accueil : la bande est répétée pour défiler sans fin, mais annoncée une seule fois. */
    public function test_categories_scroll_endlessly_but_are_announced_once(): void
    {
        $count = CuisineCategory::active()->count();
        $strip = function (string $url): array {
            preg_match('/<div data-defile.*?<\/section>/s', $this->get($url)->assertOk()->getContent(), $m);

            return [$m[0], substr_count($m[0], '<button'), substr_count($m[0], 'tabindex="-1"')];
        };

        [$html, $buttons, $hidden] = $strip('/');
        $this->assertGreaterThanOrEqual(2 * $count, $buttons);
        $this->assertSame($count, $buttons - $hidden);
        $this->assertStringNotContainsString('defile-fixe', $html);
        $this->assertStringContainsString('defile-fixe', $strip('/?categorie=pizza')[0]); // choix fait : la bande s'arrête

        CuisineCategory::query()->whereNot('slug', 'pizza')->update(['is_active' => false]);
        $this->assertSame(1, $strip('/')[1] - $strip('/')[2]); // une seule catégorie : la largeur reste remplie
        $this->assertGreaterThanOrEqual(12, $strip('/')[1]);
    }

    /** Les partenaires enregistrés avant l'arrivée des nouveaux types sont reclassés d'après leur catégorie. */
    public function test_existing_partners_are_classified_from_their_category(): void
    {
        $migration = require database_path('migrations/2026_12_25_000100_classify_partners_by_type.php');
        $before = Partner::orderBy('id')->pluck('type', 'slug');

        $migration->down();
        $this->assertSame(0, Partner::whereIn('type', ['patisserie', 'boissons'])->count());
        $migration->up();
        $this->assertEquals($before, Partner::orderBy('id')->pluck('type', 'slug'));
    }

    public function test_sky_follows_the_time_of_day(): void
    {
        foreach (['12:00' => 'jour', '18:15' => 'crepuscule', '21:00' => 'nuit', '06:20' => 'crepuscule', '02:00' => 'nuit'] as $time => $sky) {
            $this->travelTo(now('Africa/Porto-Novo')->setTimeFromTimeString($time));
            $this->get('/')->assertSee('data-heure="'.$sky.'"', false);
        }
    }

    public function test_home_works_with_an_empty_catalogue(): void
    {
        Product::query()->update(['status' => 'masque']);
        $this->get('/')->assertOk()->assertDontSee('data-fiche', false);
    }

    public function test_cart_bar_appears_with_the_total_and_not_on_the_cart_page(): void
    {
        Livewire::test(CartBar::class)->assertDontSee('Voir mon panier');

        app(Cart::class)->add(Product::where('slug', 'chawarma-poulet')->firstOrFail(), 2);

        Livewire::test(CartBar::class)->assertSee('Voir mon panier')->assertSee('2 400 F'); // prix flash
        $this->get('/')->assertSee('Voir mon panier');
        $this->get('/panier')->assertDontSee('Voir mon panier');
    }

    /** @return array{nom: string, variante: int, ouvert: bool, plats: array<int, array<string, mixed>>} */
    private function showcase(string $slug): array
    {
        preg_match('/data-menu="([^"]*)"/', $this->get('/r/'.$slug)->assertOk()->getContent(), $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    public function test_restaurant_showcase_matches_the_menu_and_opening_hours(): void
    {
        $open = $this->showcase('jojo');
        $partner = Partner::where('slug', 'jojo')->firstOrFail();

        $this->assertTrue($open['ouvert']);
        $this->assertSame($partner->name, $open['nom']);
        $this->assertLessThanOrEqual(8, count($open['plats']));
        $this->assertTrue($open['plats'][0]['commandable']); // ce qu'on peut commander passe devant
        foreach ($open['plats'] as $dish) {
            $product = Product::findOrFail($dish['id']);
            $this->assertSame($partner->id, $product->partner_id);
            $this->assertSame($product->isOrderable(), $dish['commandable']);
        }
        // Même devanture sur l'accueil et sur la page du restaurant.
        $this->assertSame($open['variante'], collect($this->stops())->firstWhere('nom', $partner->name)['variante']);

        $this->travelTo(now()->setTime(3, 0));
        $closed = $this->showcase('jojo');
        $this->assertFalse($closed['ouvert']);
        $this->assertNotContains(true, array_column($closed['plats'], 'commandable'));
    }

    public function test_restaurant_page_works_without_any_dish(): void
    {
        Product::query()->update(['status' => 'masque']);

        $this->assertSame([], $this->showcase('jojo')['plats']);
        $this->get('/r/jojo')->assertSee('Menu bientôt disponible')->assertDontSee('data-fiche', false);
    }

    public function test_dish_page_suggests_other_orderable_dishes_of_the_same_restaurant(): void
    {
        $others = Livewire::test(ProductPage::class, ['partner' => Partner::where('slug', 'jojo')->first(), 'product' => Product::where('slug', 'chawarma-poulet')->first()])
            ->assertSee('Photo d’illustration')
            ->viewData('others');

        $this->assertNotEmpty($others);
        $this->assertNotContains('chawarma-poulet', $others->pluck('slug'));
        $this->assertSame(['jojo'], $others->map(fn (Product $p) => $p->partner->slug)->unique()->values()->all());
        $this->assertTrue($others->every(fn (Product $p) => $p->isOrderable()));
    }

    public function test_page_headers_have_their_picture_for_every_sky(): void
    {
        foreach (['12:00', '18:15', '21:00'] as $time) {
            $this->travelTo(now('Africa/Porto-Novo')->setTimeFromTimeString($time));
            foreach (['/panier', '/commandes', '/connexion', '/conditions-generales'] as $url) {
                $this->assertSame(1, preg_match('#/images/entetes/[\w-]+\.webp#', $this->get($url)->assertOk()->getContent(), $m), $url);
                $this->assertFileExists(public_path($m[0]));
            }
        }
        $this->assertFileExists(public_path('images/entetes/moto.webp'));
    }

    public function test_both_zone_pickers_stay_in_sync(): void
    {
        $zone = DeliveryZone::where('name', 'Winkè')->firstOrFail();
        $header = Livewire::test(ZonePicker::class);

        Livewire::test(ZonePicker::class, ['variant' => 'accueil'])->assertSee('Livraison à')->set('zoneId', $zone->id)->assertDispatched('zone-changed');

        $this->assertSame($zone->id, ClientContext::zone()->id);
        $header->dispatch('zone-changed')->assertSet('zoneId', $zone->id);
    }
}
