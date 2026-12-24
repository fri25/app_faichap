<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Client\AccountPage;
use App\Livewire\Client\CartPage;
use App\Livewire\Client\Home;
use App\Livewire\Client\LoginPage;
use App\Livewire\Client\PartnerPage;
use App\Livewire\Client\TrackingPage;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\TermsAcceptance;
use App\Models\User;
use App\Services\Auth\OtpSender;
use App\Services\Cart\Cart;
use App\Services\OrderWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Parcours client : catalogue → panier → commande → suivi → paiement, et compte par OTP. */
class ClientJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0)); // tous les restaurants de démo sont ouverts à midi
        $this->seed(DatabaseSeeder::class);
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    private function checkout(array $overrides = []): Testable
    {
        return Livewire::test(CartPage::class)
            ->set('customerName', 'Awa Test')
            ->set('customerPhone', '01 64 99 99 99')
            ->set('zoneId', DeliveryZone::where('name', 'Winkè')->value('id'))
            ->set('landmark', 'Près du marché')
            ->set('paymentMethod', $overrides['paymentMethod'] ?? 'mtn_momo')
            ->set('acceptTerms', $overrides['acceptTerms'] ?? true)
            ->call('placeOrder');
    }

    public function test_home_lists_active_partners_and_finds_dishes(): void
    {
        $this->get('/')->assertOk()->assertSee('Jojo Grill')->assertDontSee('Grillades du Pont');

        Livewire::test(Home::class)
            ->set('search', 'chawarma')
            ->assertSee('Chawarma poulet')
            ->assertSee('Ola Food');
    }

    public function test_closed_partner_cannot_be_ordered_from(): void
    {
        $douceurs = Partner::where('slug', 'douceurs')->first(); // fermé dans les données de démo
        Livewire::test(PartnerPage::class, ['partner' => $douceurs])
            ->assertSee('fermé pour le moment')
            ->call('addToCart', $douceurs->products()->first()->id)
            ->assertDispatched('toast');

        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_guest_orders_from_two_restaurants_with_a_single_delivery(): void
    {
        $chawarma = $this->product('chawarma-poulet'); // Jojo Grill
        $bissap = $this->product('jus-de-bissap-50-cl'); // Fraîcheur Bissap

        Livewire::test(PartnerPage::class, ['partner' => $chawarma->partner])
            ->call('addToCart', $chawarma->id, 2, 'Sans piment')
            ->assertDispatched('cart-updated');
        Livewire::test(PartnerPage::class, ['partner' => $bissap->partner])->call('addToCart', $bissap->id);

        // 2 retraits à Winkè : 500 + 200 + 200 de zone
        Livewire::test(CartPage::class)->set('zoneId', DeliveryZone::where('name', 'Winkè')->value('id'))
            ->assertSee('Retraits supplémentaires (1)')->assertSee('900 FCFA');

        $this->checkout()->assertHasNoErrors()->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertSame('Awa Test', $order->customer_name);
        $this->assertSame('0164999999', $order->customer_phone);
        $this->assertSame(OrderStatus::EnAttente, $order->status);
        // Les données de démo mettent ces deux produits en vente flash (1 200 F et 350 F au lieu de 1 500 F et 500 F).
        $this->assertSame(2 * 1200 + 350, $order->products_total);
        $this->assertSame(2 * 300, $order->items()->where('product_id', $chawarma->id)->value('discount'));
        $this->assertSame(900, $order->delivery_fee);
        $this->assertSame($order->products_total + 900, $order->total);
        $this->assertSame(2, $order->subOrders()->count());
        $this->assertSame('Sans piment', $order->items()->where('product_id', $chawarma->id)->value('note'));

        // Prix figés : un changement de catalogue ne touche pas la commande.
        $chawarma->update(['public_price' => 9999]);
        $this->assertSame(1500, $order->items()->where('product_id', $chawarma->id)->value('public_price'));

        // Course : 2 retraits + 1 livraison, lien de suivi, CGU tracées, paiement en attente.
        $this->assertSame(3, $order->delivery->stops()->count());
        $this->assertNotNull($order->trackingLink);
        $this->assertTrue(TermsAcceptance::where('order_id', $order->id)->exists());
        $this->assertSame(PaymentStatus::EnAttente, $order->payments()->first()->status);
        $this->assertTrue(app(Cart::class)->isEmpty());

        $this->get('/suivi/'.$order->trackingLink->token)->assertOk()->assertSee($order->reference)->assertSee('numéro marchand');
        $this->get('/commandes')->assertSee($order->reference);
    }

    public function test_terms_must_be_accepted_and_unavailable_products_block_the_order(): void
    {
        app(Cart::class)->add($this->product('chawarma-poulet'));
        $this->checkout(['acceptTerms' => false])->assertHasErrors(['acceptTerms']);

        $this->product('chawarma-poulet')->update(['status' => 'indisponible']);
        $this->checkout()->assertHasErrors(['order']);
        $this->assertSame(7, Order::count()); // seulement les commandes de démo
    }

    public function test_mobile_money_reference_then_admin_validation(): void
    {
        app(Cart::class)->add($this->product('burger-maison'));
        $this->checkout();
        $order = Order::latest('id')->first();
        $token = $order->trackingLink->token;

        Livewire::test(TrackingPage::class, ['token' => $token])
            ->set('paymentReference', 'mp2412.1530.a1')
            ->call('submitPaymentReference')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(PaymentStatus::EnVerification, $order->payment_status);
        $this->assertSame('MP2412.1530.A1', $order->payments()->first()->provider_reference);

        app(OrderWorkflow::class)->confirmPayment($order);
        $this->assertSame(PaymentStatus::Reussi, $order->refresh()->payment_status);
        $this->assertSame(0, $order->delivery->amount_to_collect);
    }

    public function test_cash_order_lets_the_courier_collect_the_total(): void
    {
        app(Cart::class)->add($this->product('akassa-sauce'), 3);
        $this->checkout(['paymentMethod' => 'especes']);
        $order = Order::latest('id')->first();

        $this->assertSame(0, $order->payments()->count());
        $this->assertSame($order->total, $order->delivery->amount_to_collect);
    }

    public function test_otp_login_creates_an_account_and_links_previous_guest_orders(): void
    {
        $sent = [];
        $this->app->instance(OtpSender::class, new class($sent) implements OtpSender
        {
            public function __construct(private array &$sent) {}

            public function send(string $phone, string $code): void
            {
                $this->sent[$phone] = $code;
            }
        });

        app(Cart::class)->add($this->product('frites'));
        $this->checkout(); // commande sans compte au 01 64 99 99 99

        $login = Livewire::test(LoginPage::class)->set('phone', '01 64 99 99 99')->call('sendCode')->assertSet('step', 'code');
        $login->set('code', '000000')->call('verify')->assertHasErrors(['code']);
        $login->set('code', $sent['0164999999'])->call('verify')->assertSet('step', 'name');
        $login->set('name', 'Awa Test')->call('register')->assertRedirect(route('account'));

        $user = User::where('phone', '0164999999')->first();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, Order::latest('id')->value('user_id'));
    }

    public function test_invalid_phone_is_rejected_before_sending_a_code(): void
    {
        Livewire::test(LoginPage::class)->set('phone', '12345')->call('sendCode')->assertHasErrors(['phone'])->assertSet('step', 'phone');
    }

    public function test_account_profile_saves_customer_data(): void
    {
        $user = User::where('phone', '0164000001')->first(); // Awa K. (cliente de démo)
        $this->actingAs($user);

        Livewire::test(AccountPage::class)
            ->set('secondPhone', '01 64 00 02 02')
            ->set('foodPreferences', ['Sans porc', 'Végétarien'])
            ->set('deliveryInstructions', 'Sonner deux fois')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $profile = $user->customerProfile()->first();
        $this->assertSame('0164000202', $profile->second_phone);
        $this->assertSame(['Sans porc', 'Végétarien'], $profile->food_preferences);

        // Les instructions habituelles sont pré-remplies au panier.
        Livewire::test(CartPage::class)->assertSet('instructions', 'Sonner deux fois');
    }
}
