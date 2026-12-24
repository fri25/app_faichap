<?php

namespace Tests\Feature;

use App\Exceptions\WorkflowException;
use App\Filament\Admin\Resources\FlashSales\Pages\CreateFlashSale;
use App\Livewire\Client\Home;
use App\Models\DeliveryZone;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\Cart;
use App\Services\OrderPlacement;
use App\Services\OrderWorkflow;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Accueil façon maquette : catégories, ventes flash, recommandations, meilleurs deals. */
class HomeMerchandisingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        $this->seed(DatabaseSeeder::class);
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function order(string $slug, int $qty): Order
    {
        app(Cart::class)->add($this->product($slug), $qty);

        return app(OrderPlacement::class)->place([
            'customer_name' => 'Awa', 'customer_phone' => '0164111111', 'delivery_zone_id' => DeliveryZone::first()->id,
            'landmark' => 'Marché', 'payment_method' => 'especes', 'accept_terms' => true,
        ]);
    }

    public function test_home_shows_the_four_sections_of_the_mockup(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Que voulez-vous manger aujourd’hui ?', 'Ventes Flash', 'Recommandé pour vous', 'Profitez des meilleurs deals', 'Tous les restaurants'])
            ->assertSee('Plats locaux')
            ->assertSee('Plus que 14')      // stock flash du chawarma poulet
            ->assertSee('1 200 F')          // prix flash
            ->assertSee('Pâte noire, sauce gombo'); // deal : 1 200 → 1 000 F
    }

    public function test_category_filters_dishes_and_restaurants(): void
    {
        Livewire::test(Home::class)
            ->call('pickCategory', 'pizza')
            ->assertSee('Pizza margherita')
            ->assertSee('Pizza Atacora')
            ->assertDontSee('Jojo Grill')
            ->assertDontSee('Ventes Flash')
            ->call('pickCategory', 'pizza') // second clic : retour à l'accueil complet
            ->assertSee('Ventes Flash');
    }

    public function test_flash_price_applies_and_stock_is_reserved(): void
    {
        $sale = $this->product('chawarma-poulet')->runningFlashSale;
        $this->assertSame(0, $sale->sold);

        $order = $this->order('chawarma-poulet', 3);

        $item = $order->items()->first();
        $this->assertSame(1500, $item->public_price);   // prix public figé
        $this->assertSame(3 * 300, $item->discount);     // réduction flash tracée
        $this->assertSame(1400, $item->partner_price);  // le restaurant garde son prix
        $this->assertSame($sale->id, $item->flash_sale_id);
        $this->assertSame(3 * 1200, $order->products_total);
        $this->assertSame(3, $sale->fresh()->sold);
    }

    public function test_client_is_warned_when_flash_stock_runs_out(): void
    {
        $sale = $this->product('burger-maison')->runningFlashSale; // stock 9
        $sale->update(['sold' => 8]);

        $this->assertThrows(fn () => $this->order('burger-maison', 2), WorkflowException::class, 'plus que 1 disponible(s)');
        $this->assertSame(8, $sale->fresh()->sold);
        $this->assertSame(7, Order::count()); // aucune commande créée
    }

    public function test_ended_or_sold_out_sales_fall_back_to_the_normal_price(): void
    {
        $product = $this->product('burger-maison');
        $product->runningFlashSale->update(['sold' => 9]); // épuisée

        $product = $product->fresh();
        $this->assertFalse($product->isOnFlashSale());
        $this->assertSame(2000, $product->priceNow());

        $this->travel(9)->hours(); // les ventes de démo durent 8 heures
        $this->assertFalse($this->product('chawarma-poulet')->isOnFlashSale());
    }

    public function test_stock_is_given_back_when_the_restaurant_refuses_or_the_order_is_cancelled(): void
    {
        $sale = $this->product('chawarma-poulet')->runningFlashSale;

        $refused = $this->order('chawarma-poulet', 2);
        app(OrderWorkflow::class)->refuse($refused->subOrders->first(), 'Rupture de stock');
        $this->assertSame(0, $sale->fresh()->sold);

        $cancelled = $this->order('chawarma-poulet', 4);
        $this->assertSame(4, $sale->fresh()->sold);
        app(OrderWorkflow::class)->cancel($cancelled, 'Client injoignable');
        $this->assertSame(0, $sale->fresh()->sold);
    }

    public function test_admin_cannot_set_a_flash_price_above_the_public_price(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', '0190000000')->first());
        $product = $this->product('frites'); // 800 F

        Livewire::test(CreateFlashSale::class)
            ->fillForm(['product_id' => $product->id, 'flash_price' => 900, 'stock' => 10, 'starts_at' => now(), 'ends_at' => now()->addHour()])
            ->call('create')
            ->assertHasFormErrors(['flash_price']);

        Livewire::test(CreateFlashSale::class)
            ->fillForm(['product_id' => $product->id, 'flash_price' => 600, 'stock' => 10, 'starts_at' => now(), 'ends_at' => now()->addHour()])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(600, $product->fresh()->priceNow());
        $this->assertTrue(FlashSale::where('product_id', $product->id)->exists());
    }

    public function test_admin_pages_for_categories_and_flash_sales_open(): void
    {
        $this->actingAs(User::where('phone', '0190000000')->first());
        $this->get('/admin/cuisine-categories')->assertOk()->assertSee('Plats locaux');
        $this->get('/admin/flash-sales')->assertOk()->assertSee('Chawarma poulet');
    }
}
