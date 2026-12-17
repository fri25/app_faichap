<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\TrackingLink;
use App\Models\User;
use App\Services\DeliveryFeeCalculator;
use App\Services\OrderStatusResolver;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_delivery_fee_adds_a_supplement_per_extra_pickup_and_zone_without_multiplying(): void
    {
        $calc = app(DeliveryFeeCalculator::class);
        $winke = DeliveryZone::where('name', 'Winkè')->first(); // +200

        $this->assertSame(500, $calc->calculate(1));
        $this->assertSame(700, $calc->calculate(2));
        $this->assertSame(1100, $calc->calculate(3, $winke)); // 500 + 2×200 + 200
        $this->assertSame(0, $calc->calculate(0));
    }

    public function test_price_changes_are_recorded_with_author(): void
    {
        $admin = User::where('phone', '0190000000')->first();
        $this->actingAs($admin);
        $product = Product::first();
        $before = $product->priceHistory()->count();

        $product->update(['partner_price' => $product->partner_price - 50]);
        $product->update(['name' => 'Nouveau nom']); // pas un changement de prix

        $this->assertSame($before + 1, $product->priceHistory()->count());
        $this->assertSame($admin->id, $product->priceHistory()->first()->changed_by);
    }

    public function test_order_status_is_derived_from_sub_orders(): void
    {
        $resolver = app(OrderStatusResolver::class);
        $order = Order::whereHas('subOrders', fn ($q) => $q->where('status', 'en_attente'))->first();
        $this->assertSame(OrderStatus::EnAttente, $order->status);

        // Tous les restaurants refusent : la commande est annulée.
        $order->subOrders()->update(['status' => SubOrderStatus::Refusee, 'refusal_reason' => 'Rupture']);
        $resolver->refresh($order->fresh());
        $order->refresh();

        $this->assertSame(OrderStatus::Annulee, $order->status);
        $this->assertNotNull($order->cancelled_at);
    }

    public function test_tracking_tokens_are_long_and_unique(): void
    {
        $tokens = TrackingLink::pluck('token');
        $this->assertTrue($tokens->every(fn ($t) => strlen($t) >= 32));
        $this->assertSame($tokens->count(), $tokens->unique()->count());
    }
}
