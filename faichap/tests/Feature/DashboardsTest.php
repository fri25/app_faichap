<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SettlementMethod;
use App\Enums\SubOrderStatus;
use App\Filament\Admin\Widgets\AlertesATraiter;
use App\Filament\Admin\Widgets\Finance;
use App\Filament\Partenaire\Resources\SubOrders\Pages\ListSubOrders;
use App\Filament\Partenaire\Widgets\CommandesATraiter;
use App\Filament\Partenaire\Widgets\MesReglements;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Partner;
use App\Models\PartnerSettlement;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\Fcfa;
use App\Support\PartnerBalance;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tableaux de bord et habillage des espaces restaurant et admin. */
class DashboardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function asPartnerOf(SubOrder $sub): User
    {
        Filament::setCurrentPanel('partenaire');
        $user = User::where('partner_id', $sub->partner_id)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    private function asStaff(string $phone): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('phone', $phone)->firstOrFail());
    }

    public function test_login_pages_wear_the_brand_and_hide_the_order_alerts(): void
    {
        $this->get('/partenaire/login')->assertOk()
            ->assertSee('Espace partenaire')->assertSee('/images/entetes/equipe-', false)
            ->assertDontSee('faichap-push.js', false); // le suivi des commandes demande d'être connecté
        $this->get('/admin/login')->assertOk()->assertSee('Administration')->assertSee('/images/entetes/route-', false);
    }

    public function test_partner_dashboard_shows_only_its_own_orders_to_handle(): void
    {
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->firstOrFail();
        $this->asPartnerOf($sub);
        $others = SubOrder::where('partner_id', '!=', $sub->partner_id)->get();

        $this->get('/partenaire')->assertOk()->assertSee($sub->partner->name)->assertSee('Ne manquez aucune commande');
        Livewire::test(CommandesATraiter::class)
            ->assertCanSeeTableRecords([$sub])->assertCanNotSeeTableRecords($others)
            ->assertSee($sub->items->first()->product_name)->assertSee(Fcfa::format($sub->subtotal_partner))
            ->callAction(TestAction::make('accept')->table($sub), data: ['prep_minutes' => 25])->assertHasNoFormErrors()
            ->assertDispatched('commandes-changees');

        $this->assertSame(SubOrderStatus::Acceptee, $sub->refresh()->status);
    }

    public function test_an_order_cancelled_by_faichap_leaves_the_partner_to_do_list(): void
    {
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->firstOrFail();
        $this->asPartnerOf($sub);
        $pending = $this->getJson('/partenaire-alertes')->json('pending');

        $sub->order->update(['cancelled_at' => now(), 'status' => OrderStatus::Annulee]);

        $this->getJson('/partenaire-alertes')->assertJson(['pending' => $pending - 1]);
        Livewire::test(CommandesATraiter::class)->assertCanNotSeeTableRecords([$sub]);
        Livewire::test(ListSubOrders::class)->set('activeTab', 'passees')->assertCanSeeTableRecords([$sub])->assertSee('Annulée')
            ->assertActionHidden(TestAction::make('accept')->table($sub));
    }

    public function test_partner_order_page_shows_the_real_amounts(): void
    {
        $sub = SubOrder::where('subtotal_partner', '>', 0)->firstOrFail();
        $this->asPartnerOf($sub);
        $item = $sub->items->first();

        $this->get('/partenaire/sub-orders/'.$sub->id)->assertOk()
            ->assertSee('Commande '.$sub->order->reference)->assertSee($item->product_name)
            ->assertSee(Fcfa::format($item->partner_price * $item->quantity))->assertSee(Fcfa::format($sub->subtotal_partner))
            ->assertDontSee('Partner price')->assertDontSee($sub->order->customer_phone);
    }

    public function test_partner_balance_counts_delivered_sales_minus_settlements(): void
    {
        $sub = SubOrder::whereHas('order', fn ($q) => $q->where('status', OrderStatus::Terminee))->firstOrFail();
        SubOrder::where('partner_id', $sub->partner_id)->whereKeyNot($sub->id)->update(['status' => SubOrderStatus::Refusee]);
        $sub->update(['subtotal_partner' => 5000]);
        PartnerSettlement::where('partner_id', $sub->partner_id)->delete();
        $before = PartnerBalance::totalDue();

        PartnerSettlement::create(['partner_id' => $sub->partner_id, 'amount' => 1800, 'method' => SettlementMethod::MobileMoney, 'reference' => 'MP-77', 'paid_at' => now()]);

        $this->assertSame(3200, PartnerBalance::of($sub->partner_id)->due());
        $this->assertSame($before - 1800, PartnerBalance::totalDue());

        // Une avance n'est pas une dette, et ne réduit pas ce qui est dû aux autres partenaires.
        $other = Partner::whereKeyNot($sub->partner_id)->whereDoesntHave('subOrders')->firstOrFail();
        PartnerSettlement::create(['partner_id' => $other->id, 'amount' => 9000, 'method' => SettlementMethod::Especes, 'paid_at' => now()]);
        $this->assertSame(0, PartnerBalance::of($other->id)->due());
        $this->assertSame($before - 1800, PartnerBalance::totalDue());

        $this->asPartnerOf($sub);
        Livewire::test(MesReglements::class)->assertSee(Fcfa::format(3200))->assertSee('MP-77');
    }

    public function test_admin_dashboard_follows_the_permissions(): void
    {
        $this->asStaff('0163000003'); // comptable : l'argent, pas les opérations
        SubOrder::where('status', SubOrderStatus::EnAttente)->firstOrFail()->forceFill(['created_at' => now()->subMinutes(30)])->save();
        $order = Order::has('subOrders')->whereNull('cancelled_at')->firstOrFail();
        $order->update(['payment_status' => PaymentStatus::EnVerification]);

        $this->get('/admin')->assertOk()->assertSee('L’argent')->assertDontSee('Commandes du jour')
            ->assertSee('Paiement à vérifier')->assertSee($order->reference)->assertDontSee('ne répond pas');
    }

    public function test_operations_manager_sees_alerts_but_not_the_money(): void
    {
        $this->asStaff('0163000001');
        Order::whereNull('cancelled_at')->firstOrFail()->update(['payment_status' => PaymentStatus::EnVerification]);
        $this->get('/admin')->assertOk()->assertDontSee('Paiement à vérifier')->assertSee('À traiter')->assertSee('Commandes du jour')->assertDontSee('L’argent');
    }

    public function test_admin_alerts_name_the_partner_who_does_not_answer(): void
    {
        $this->asStaff('0190000000');
        SubOrder::query()->update(['created_at' => now()]);
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->firstOrFail();
        Livewire::test(AlertesATraiter::class)->assertDontSee('ne répond pas');

        $sub->forceFill(['created_at' => now()->subMinutes(30)])->save();
        Livewire::test(AlertesATraiter::class)->assertSee($sub->partner->name.' ne répond pas')->assertSee($sub->order->reference);
    }

    public function test_finance_excludes_refused_restaurants_and_cancelled_orders(): void
    {
        $this->asStaff('0190000000');
        $old = now()->subMonths(2);
        Order::query()->update(['created_at' => $old]);
        Delivery::query()->update(['created_at' => $old]);
        Payment::query()->update(['confirmed_at' => $old]);

        $order = Order::has('subOrders', '=', 2)->firstOrFail();
        [$kept, $refused] = $order->subOrders;
        $kept->update(['status' => SubOrderStatus::Acceptee, 'subtotal_public' => 3000, 'subtotal_partner' => 2500]);
        $refused->update(['status' => SubOrderStatus::Refusee, 'subtotal_public' => 2000, 'subtotal_partner' => 1500]);
        $order->forceFill([
            'status' => OrderStatus::Confirmee, 'created_at' => now(), 'products_total' => 3000, 'discount_products' => 200,
            'delivery_fee' => 700, 'delivery_fee_adjustment' => 0, 'discount_delivery' => 0, 'service_fee' => 0, 'total' => 3500,
        ])->save();
        Payment::create(['order_id' => $order->id, 'gateway' => 'cash', 'method' => PaymentMethod::Especes, 'amount' => 3500, 'status' => PaymentStatus::Reussi, 'idempotency_key' => 'essai-finance', 'confirmed_at' => now()]);
        Order::whereKeyNot($order->id)->firstOrFail()->forceFill(['status' => OrderStatus::Annulee, 'created_at' => now()])->save();

        $figures = Livewire::test(Finance::class)->instance()->figures();

        $this->assertSame([3500, 700, 300, 3500], [$figures['turnover'], $figures['delivery'], $figures['margin'], $figures['collected']]);
        Livewire::test(Finance::class)->call('show', 'mois')->assertSet('period', 'mois')->call('show', 'inconnu')->assertSet('period', 'jour');
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('300 FCFA'); // même marge sur la fiche
    }

    public function test_delivery_page_shows_the_amount_to_collect(): void
    {
        $this->asStaff('0190000000');
        $delivery = Delivery::where('status', '!=', DeliveryStatus::Annulee)->firstOrFail();
        $delivery->update(['amount_to_collect' => 4200]);

        $this->get('/admin/deliveries/'.$delivery->id)->assertOk()->assertSee('Course '.$delivery->reference)->assertSee(Fcfa::format(4200));
    }
}
