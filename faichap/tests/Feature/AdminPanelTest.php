<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function staff(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    public static function adminPages(): array
    {
        return [
            ['/admin'], ['/admin/orders'], ['/admin/deliveries'], ['/admin/partners'], ['/admin/partners/create'],
            ['/admin/products'], ['/admin/products/create'], ['/admin/couriers'], ['/admin/couriers/create'],
            ['/admin/users'], ['/admin/users/create'], ['/admin/delivery-zones'], ['/admin/pricing-rules'],
            ['/admin/partner-settlements'], ['/admin/partner-settlements/create'], ['/admin/notification-logs'], ['/admin/incidents'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_super_admin_can_open_every_admin_page(string $url): void
    {
        $this->actingAs($this->staff('0190000000'))->get($url)->assertOk();
    }

    public function test_record_pages_open(): void
    {
        $admin = $this->staff('0190000000');
        $this->actingAs($admin)->get('/admin/orders/'.Order::first()->id)->assertOk()->assertSee(Order::first()->reference);
        $this->actingAs($admin)->get('/admin/deliveries/'.Delivery::whereNull('order_id')->first()->id)->assertOk();
        $this->actingAs($admin)->get('/admin/partners/'.Partner::first()->id.'/edit')->assertOk();
        $this->actingAs($admin)->get('/admin/products/'.Product::first()->id.'/edit')->assertOk();
    }

    // Un seul utilisateur par test : AuthenticateSession déconnecte en cas de changement de compte.
    public function test_accountant_reads_orders_and_manages_finance(): void
    {
        $comptable = $this->staff('0163000003');
        $this->actingAs($comptable)->get('/admin/partner-settlements')->assertOk();
        $this->actingAs($comptable)->get('/admin/orders')->assertOk(); // pour valider les paiements (SecurityTest)
        $this->actingAs($comptable)->get('/admin/deliveries')->assertForbidden();
        $this->actingAs($comptable)->get('/admin/products')->assertForbidden();
    }

    public function test_operations_manager_sees_orders_but_not_finance(): void
    {
        $operations = $this->staff('0163000001');
        $this->actingAs($operations)->get('/admin/orders')->assertOk();
        $this->actingAs($operations)->get('/admin/partner-settlements')->assertForbidden();
        $this->actingAs($operations)->get('/admin/users')->assertForbidden();
    }

    public function test_partner_enters_partner_panel_only(): void
    {
        $partnerUser = User::whereNotNull('partner_id')->firstOrFail();
        $this->actingAs($partnerUser)->get('/admin')->assertForbidden();
        $this->actingAs($partnerUser)->get('/partenaire')->assertOk();
    }

    public function test_courier_cannot_enter_admin_panel(): void
    {
        $courier = User::has('courier')->firstOrFail();
        $this->actingAs($courier)->get('/admin')->assertForbidden();
    }

    public function test_login_pages_render(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Numéro de téléphone');
        $this->get('/partenaire/login')->assertOk();
    }

    public function test_public_tracking_link_shows_order_progress(): void
    {
        $order = Order::with('trackingLink')->first();
        $this->get('/suivi/'.$order->trackingLink->token)->assertOk()->assertSee($order->reference);
        $this->get('/suivi/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_partner_only_sees_own_catalog_and_orders(): void
    {
        $partner = Partner::where('slug', 'jojo')->first();
        $user = User::where('partner_id', $partner->id)->first();
        $own = Product::where('partner_id', $partner->id)->first();
        $other = Product::where('partner_id', '!=', $partner->id)->first();

        $this->actingAs($user)->get('/partenaire/products')->assertOk()->assertSee($own->name)->assertDontSee($other->name);
        $this->actingAs($user)->get('/partenaire/products/'.$other->id.'/edit')->assertNotFound();
        $this->actingAs($user)->get('/partenaire/sub-orders')->assertOk();
    }
}
