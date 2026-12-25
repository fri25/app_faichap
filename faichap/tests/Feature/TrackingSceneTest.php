<?php

namespace Tests\Feature;

use App\Enums\DeliveryStopType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\User;
use App\Services\DeliveryWorkflow;
use App\Services\OrderWorkflow;
use App\Support\TrackingScene;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Suivi en 3D : la scène ne montre que des étapes réellement validées, et rien de privé. */
class TrackingSceneTest extends TestCase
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
        $this->admin = User::where('phone', '0190000000')->firstOrFail();
    }

    private function order(string $reference): Order
    {
        return Order::where('reference', $reference)->firstOrFail();
    }

    /** État affiché par la page publique (relu depuis le HTML, comme le fait la scène). */
    private function shown(string $token): array
    {
        preg_match('/data-scene="([^"]*)"/', $this->get('/suivi/'.$token)->assertOk()->getContent(), $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    public function test_scene_follows_each_real_step_until_delivery(): void
    {
        $order = $this->order('FC-1044');
        $token = $order->trackingLink->token;
        $sub = $order->subOrders->first();
        $delivery = $order->delivery;
        $this->assertSame($sub->partner->type->awning(), $this->shown($token)['arrets'][0]['toile']); // même stand que sur l'accueil
        $state = function () use ($token): array {
            $s = $this->shown($token);

            return [$s['etape'], $s['livreur'], $s['arrets'][0]['statut']];
        };

        $this->assertSame(['avant', false, 'attente'], $state());

        $this->orders->accept($sub, 25, $this->admin);
        $this->assertSame(['avant', false, 'acceptee'], $state());

        $this->orders->startPreparation($sub->refresh());
        $this->assertSame(['avant', false, 'cuisine'], $state());

        $this->orders->markReady($sub->refresh());
        $this->deliveries->assign($delivery, Courier::where('is_active', true)->firstOrFail(), $this->admin);
        $this->assertSame(['avant', false, 'prete'], $state()); // le livreur n'a pas encore accepté

        $this->deliveries->respond($delivery->refresh(), accept: true);
        $this->assertSame(['avant', true, 'prete'], $state());

        $this->deliveries->pickUp($delivery->stops()->where('type', DeliveryStopType::Retrait)->first());
        $this->assertSame(['avant', true, 'recuperee'], $state());

        $this->deliveries->depart($delivery->refresh());
        $this->assertSame(['route', true, 'recuperee'], $state());

        $this->deliveries->complete($delivery->refresh());
        $this->assertSame(['livree', true, 'recuperee'], $state());
        $this->get('/suivi/'.$token)->assertSee('Bon appétit');
    }

    /** Un état inconnu du script ferait échouer la scène. */
    public function test_every_sub_order_status_has_its_bubble_in_the_scene(): void
    {
        preg_match('/const BULLES = \{(.*?)^\};/ms', file_get_contents(resource_path('js/monde.js')), $m);
        preg_match_all('/^    (\w+): \[/m', $m[1], $known);
        $order = $this->order('FC-1044');

        foreach (SubOrderStatus::cases() as $status) {
            $order->subOrders->first()->status = $status;
            $this->assertContains(TrackingScene::forOrder($order)['scene']['arrets'][0]['statut'], $known[1], $status->value);
        }
    }

    public function test_cancelled_order_has_no_scene(): void
    {
        $order = $this->orders->cancel($this->order('FC-1043'), 'Client injoignable', $this->admin);

        $this->assertSame(OrderStatus::Annulee, $order->refresh()->status);
        $this->get('/suivi/'.$order->trackingLink->token)->assertOk()
            ->assertDontSee('data-suivi', false)
            ->assertSee('Commande annulée')
            ->assertSee('Client injoignable');
    }

    public function test_manual_delivery_scene_never_shows_addresses(): void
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
            'courier_id' => Courier::where('is_active', true)->firstOrFail()->id,
        ], $this->admin);
        $token = $delivery->trackingLink->token;

        $this->assertSame('avant', $this->shown($token)['etape']);
        $this->get('/suivi/'.$token)->assertOk()
            ->assertDontSee('Gare routière')->assertDontSee('près du marché')
            ->assertDontSee('Mme Kora')->assertDontSee('65 00 00 99');
    }

    /** Les lignes du ticket tiennent compte de la remise des ventes flash : leur somme tombe juste. */
    public function test_ticket_lines_add_up_to_the_total(): void
    {
        $order = $this->order('FC-1043');
        $item = $order->subOrders->first()->items->first();
        $item->update(['public_price' => 1500, 'quantity' => 2, 'discount' => 600]);

        $this->get('/suivi/'.$order->trackingLink->token)->assertOk()
            ->assertSee('2 400 FCFA')
            ->assertDontSee('3 000 FCFA');
    }
}
