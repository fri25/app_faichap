<?php

namespace Tests\Feature;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopType;
use App\Enums\IncidentType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Exceptions\WorkflowException;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryWorkflow;
use App\Services\OrderWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private OrderWorkflow $orders;

    private DeliveryWorkflow $deliveries;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->orders = app(OrderWorkflow::class);
        $this->deliveries = app(DeliveryWorkflow::class);
        $this->admin = User::where('phone', '0190000000')->first();
    }

    /** FC-1044 : un seul restaurant (IB), en attente, paiement à la livraison, sans livreur. */
    private function singleRestaurantOrder(): Order
    {
        return Order::where('reference', 'FC-1044')->firstOrFail();
    }

    /** FC-1043 : deux restaurants (Tata Nadine en attente, Douceurs acceptée), payée par Moov. */
    private function twoRestaurantOrder(): Order
    {
        return Order::where('reference', 'FC-1043')->firstOrFail();
    }

    private function courier(): Courier
    {
        return Courier::where('is_active', true)->firstOrFail();
    }

    public function test_full_cycle_from_acceptance_to_delivery_with_cash_payment(): void
    {
        $order = $this->singleRestaurantOrder();
        $sub = $order->subOrders->first();
        $delivery = $order->delivery;
        $courier = $this->courier();

        $this->orders->accept($sub, 25, $this->admin);
        $order->refresh();
        $this->assertSame(OrderStatus::Confirmee, $order->status);
        $this->assertNotNull($order->confirmed_at);

        $this->orders->startPreparation($sub->refresh());
        $this->assertSame(OrderStatus::EnPreparation, $order->refresh()->status);

        $this->orders->markReady($sub->refresh());
        $this->deliveries->assign($delivery, $courier, $this->admin);
        $this->assertSame(OrderStatus::LivreurAffecte, $order->refresh()->status);
        $this->assertSame(CourierAcceptance::Proposee, $delivery->refresh()->courier_acceptance);

        $this->deliveries->respond($delivery, accept: true);
        $pickup = $delivery->stops()->where('type', DeliveryStopType::Retrait)->first();
        $this->deliveries->pickUp($pickup);
        $this->assertSame(OrderStatus::ProduitsRecuperes, $order->refresh()->status);

        $this->deliveries->depart($delivery->refresh());
        $this->assertSame(OrderStatus::EnLivraison, $order->refresh()->status);

        $this->deliveries->complete($delivery->refresh());
        $order->refresh();
        $this->assertSame(OrderStatus::Terminee, $order->status);
        $this->assertSame(PaymentStatus::Reussi, $order->payment_status);
        $this->assertSame($order->total, (int) $order->payments()->sum('amount'));

        // Rémunération : 70 % des frais de livraison (règle de démonstration).
        $this->assertSame((int) round($order->delivery_fee * 0.7), $delivery->earning->amount);
    }

    public function test_refusal_removes_the_restaurant_and_recalculates_amounts(): void
    {
        $order = $this->twoRestaurantOrder();
        $nadine = $order->subOrders->firstWhere('status', SubOrderStatus::EnAttente);
        $kept = $order->subOrders->firstWhere('status', SubOrderStatus::Acceptee);
        $stopsBefore = $order->delivery->stops()->count();

        $this->orders->refuse($nadine, 'Rupture de stock', $this->admin);
        $order->refresh();

        $this->assertSame($kept->subtotal_public, $order->products_total);
        $this->assertSame(600, $order->delivery_fee); // 1 seul retrait : 500 de base + 100 de zone (Kantaborifa)
        $this->assertSame($order->products_total + $order->delivery_fee, $order->total);
        $this->assertSame($stopsBefore - 1, $order->delivery->stops()->count());
        // L'autre restaurant a accepté : la commande est confirmée.
        $this->assertSame(OrderStatus::Confirmee, $order->status);
        // Alerte dans la cloche de l'équipe.
        $this->assertGreaterThan(0, $this->admin->notifications()->count());
    }

    public function test_order_is_cancelled_when_every_restaurant_refuses(): void
    {
        $order = $this->singleRestaurantOrder();
        $this->orders->refuse($order->subOrders->first(), 'Fermé exceptionnellement');

        $order->refresh();
        $this->assertSame(OrderStatus::Annulee, $order->status);
        $this->assertSame(0, $order->total);
    }

    public function test_refusal_requires_a_reason_and_a_sub_order_cannot_be_accepted_twice(): void
    {
        $sub = $this->singleRestaurantOrder()->subOrders->first();

        $this->assertThrows(fn () => $this->orders->refuse($sub, '  '), WorkflowException::class);

        $this->orders->accept($sub, 20);
        $this->assertThrows(fn () => $this->orders->accept($sub->refresh(), 20), WorkflowException::class);
    }

    public function test_courier_must_accept_and_collect_every_pickup_before_leaving(): void
    {
        $order = $this->twoRestaurantOrder();
        $delivery = $order->delivery;
        $this->orders->accept($order->subOrders->firstWhere('status', SubOrderStatus::EnAttente), 15);
        $this->deliveries->assign($delivery, $this->courier());

        $firstPickup = $delivery->stops()->where('type', DeliveryStopType::Retrait)->first();
        $this->assertThrows(fn () => $this->deliveries->pickUp($firstPickup), WorkflowException::class, 'Le livreur doit d’abord accepter la course.');

        $this->deliveries->respond($delivery->refresh(), true);
        $this->deliveries->pickUp($firstPickup);
        $this->assertThrows(fn () => $this->deliveries->depart($delivery->refresh()), WorkflowException::class);
    }

    public function test_courier_declining_puts_the_delivery_back_to_assign_and_alerts_staff(): void
    {
        $delivery = $this->singleRestaurantOrder()->delivery;
        $this->deliveries->assign($delivery, $this->courier());
        $this->deliveries->respond($delivery->refresh(), accept: false);

        $delivery->refresh();
        $this->assertNull($delivery->courier_id);
        $this->assertSame(DeliveryStatus::AAffecter, $delivery->status);
        $this->assertSame(CourierAcceptance::Refusee, $delivery->courier_acceptance);
        $this->assertTrue($this->admin->notifications()->exists());
    }

    public function test_delivery_fee_adjustment_updates_total_until_departure(): void
    {
        $order = $this->singleRestaurantOrder();
        $before = $order->total;

        $this->orders->adjustDeliveryFee($order, -200, 'Client fidèle', $this->admin);
        $this->assertSame($before - 200, $order->refresh()->total);
        $this->assertSame($order->total, $order->delivery->amount_to_collect); // paiement à la livraison

        $this->assertThrows(fn () => $this->orders->adjustDeliveryFee($order, -10000, 'Trop'), WorkflowException::class);
    }

    public function test_cancellation_then_refund_of_a_paid_order(): void
    {
        $order = $this->twoRestaurantOrder(); // payée
        $this->orders->cancel($order, 'Client injoignable', $this->admin);

        $order->refresh();
        $this->assertSame(OrderStatus::Annulee, $order->status);
        $this->assertSame(DeliveryStatus::Annulee, $order->delivery->status);
        $this->assertSame(PaymentStatus::Reussi, $order->payment_status); // rien n'est remboursé tant que ce n'est pas fait

        $this->assertThrows(fn () => $this->orders->recordRefund($order, $order->total + 1, 'Trop', null), WorkflowException::class);
        $this->orders->recordRefund($order, $order->total, 'Annulation', 'MOOV-REF-1', $this->admin);
        $this->assertSame(PaymentStatus::Rembourse, $order->refresh()->payment_status);
    }

    public function test_manual_delivery_full_cycle(): void
    {
        $delivery = $this->deliveries->createManual([
            'customer_name' => 'Mme Kora',
            'customer_phone' => '01 65 00 00 99',
            'source' => OrderSource::Telephone,
            'service_type' => ServiceType::Colis,
            'pickup_location' => 'Gare routière',
            'destination' => 'Winkè, près du marché',
            'package_description' => 'Carton de 3 kg',
            'price' => 1500,
            'courier_id' => $this->courier()->id,
        ], $this->admin);

        $this->assertMatchesRegularExpression('/^CRS-M\d{4,}$/', $delivery->reference);
        $this->assertSame('0165000099', $delivery->customer_phone);
        $this->assertNotNull($delivery->trackingLink);

        $this->deliveries->respond($delivery, true);
        $this->deliveries->pickUp($delivery->stops()->first());
        $this->deliveries->depart($delivery->refresh());
        $this->deliveries->complete($delivery->refresh());

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Livree, $delivery->status);
        $this->assertSame(1500, (int) $delivery->payments()->sum('amount'));
        $this->assertSame(1050, $delivery->earning->amount); // 70 % de 1 500
    }

    public function test_incident_is_recorded_and_alerts_staff(): void
    {
        $delivery = Delivery::where('status', DeliveryStatus::EnLivraison)->firstOrFail();
        $incident = $this->deliveries->reportIncident($delivery, IncidentType::ClientInjoignable, 'Trois appels sans réponse');

        $this->assertSame($delivery->courier_id, $incident->courier_id);
        $this->assertTrue($this->admin->notifications()->exists());

        $this->deliveries->resolveIncident($incident, 'Client rappelé, livré', $this->admin);
        $this->assertThrows(fn () => $this->deliveries->resolveIncident($incident->refresh(), 'x'), WorkflowException::class);
    }

    public function test_partner_without_answer_triggers_a_single_alert(): void
    {
        $sub = $this->singleRestaurantOrder()->subOrders->first();
        $sub->forceFill(['created_at' => now()->subMinutes(30)])->save();

        Artisan::call('faichap:check-partner-responses');
        Artisan::call('faichap:check-partner-responses');

        $alerts = $this->admin->notifications()->get()->filter(fn ($n) => str_contains($n->data['title'] ?? '', 'ne répond pas'));
        $this->assertCount(1, $alerts);
    }
}
