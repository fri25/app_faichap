<?php

namespace Tests\Feature;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Filament\Admin\Resources\Deliveries\Pages\CreateDelivery;
use App\Filament\Admin\Resources\Deliveries\Pages\ViewDelivery;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Partenaire\Resources\SubOrders\Pages\ListSubOrders;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Les boutons de l'admin et de l'espace partenaire déclenchent bien les transitions. */
class WorkflowUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function asAdmin(): User
    {
        Filament::setCurrentPanel('admin');
        $admin = User::where('phone', '0190000000')->first();
        $this->actingAs($admin);

        return $admin;
    }

    public function test_partner_accepts_then_marks_ready_from_the_orders_table(): void
    {
        Filament::setCurrentPanel('partenaire');
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->whereHas('order', fn ($q) => $q->where('reference', 'FC-1044'))->first();
        $this->actingAs(User::where('partner_id', $sub->partner_id)->first());

        Livewire::test(ListSubOrders::class)
            ->callAction(TestAction::make('accept')->table($sub), data: ['prep_minutes' => 15])
            ->assertHasNoFormErrors();

        $sub->refresh();
        $this->assertSame(SubOrderStatus::Acceptee, $sub->status);
        $this->assertSame(15, $sub->prep_minutes);
        $this->assertSame(OrderStatus::Confirmee, $sub->order->status);

        Livewire::test(ListSubOrders::class)->callAction(TestAction::make('markReady')->table($sub));
        $this->assertSame(SubOrderStatus::Prete, $sub->refresh()->status);
    }

    public function test_partner_refusal_requires_a_reason(): void
    {
        Filament::setCurrentPanel('partenaire');
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->first();
        $this->actingAs(User::where('partner_id', $sub->partner_id)->first());

        Livewire::test(ListSubOrders::class)
            ->callAction(TestAction::make('refuse')->table($sub), data: ['reason' => null])
            ->assertHasFormErrors(['reason' => 'required']);
        $this->assertSame(SubOrderStatus::EnAttente, $sub->refresh()->status);

        Livewire::test(ListSubOrders::class)
            ->callAction(TestAction::make('refuse')->table($sub), data: ['reason' => 'Rupture de stock']);
        $this->assertSame(SubOrderStatus::Refusee, $sub->refresh()->status);
        $this->assertSame('Rupture de stock', $sub->refusal_reason);
    }

    public function test_admin_assigns_a_courier_and_records_his_answer(): void
    {
        $this->asAdmin();
        $delivery = Order::where('reference', 'FC-1044')->first()->delivery;
        $courier = Courier::where('is_active', true)->first();

        Livewire::test(ViewDelivery::class, ['record' => $delivery->getRouteKey()])
            ->callAction('assign', data: ['courier_id' => $courier->id])
            ->assertHasNoFormErrors();

        $delivery->refresh();
        $this->assertSame($courier->id, $delivery->courier_id);
        $this->assertSame(CourierAcceptance::Proposee, $delivery->courier_acceptance);

        Livewire::test(ViewDelivery::class, ['record' => $delivery->getRouteKey()])
            ->callAction('courierAccepts');

        $this->assertSame(CourierAcceptance::Acceptee, $delivery->refresh()->courier_acceptance);
    }

    public function test_admin_departure_is_blocked_while_pickups_remain(): void
    {
        $this->asAdmin();
        $delivery = Order::where('reference', 'FC-1041')->first()->delivery; // livreur accepté, un restaurant encore en préparation

        Livewire::test(ViewDelivery::class, ['record' => $delivery->getRouteKey()])
            ->callAction('depart')
            ->assertNotified('Action impossible');

        $this->assertSame(DeliveryStatus::Affectee, $delivery->refresh()->status);
    }

    public function test_admin_cancels_an_order_with_a_reason(): void
    {
        $this->asAdmin();
        $order = Order::where('reference', 'FC-1042')->first();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancel', data: ['reason' => 'Client injoignable'])
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Annulee, $order->status);
        $this->assertSame('Client injoignable', $order->cancel_reason);
    }

    public function test_admin_creates_a_manual_delivery_from_the_form(): void
    {
        $this->asAdmin();

        Livewire::test(CreateDelivery::class)
            ->fillForm([
                'source' => OrderSource::Whatsapp->value,
                'service_type' => ServiceType::Documents->value,
                'customer_name' => 'M. Sika',
                'customer_phone' => '01 67 00 00 01',
                'pickup_location' => 'Mairie',
                'destination' => 'Ourbouga',
                'price' => 1000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $delivery = Delivery::where('customer_name', 'M. Sika')->firstOrFail();
        $this->assertSame(DeliveryStatus::AAffecter, $delivery->status);
        $this->assertSame(1000, $delivery->amount_to_collect);
        $this->assertSame(2, $delivery->stops()->count());
    }
}
