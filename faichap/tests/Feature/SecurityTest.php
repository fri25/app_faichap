<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Exceptions\WorkflowException;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Admin\Resources\Orders\RelationManagers\SubOrdersRelationManager;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Widgets\AlertesATraiter;
use App\Filament\Pages\Auth\EditPassword;
use App\Filament\Pages\Auth\Login;
use App\Filament\Partenaire\Resources\Products\Pages\EditProduct;
use App\Livewire\Client\CartPage;
use App\Livewire\Client\LoginPage;
use App\Livewire\Courier\LoginPage as CourierLoginPage;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\Channels\LogSmsGateway;
use App\Notifications\Channels\LogWhatsAppClient;
use App\Notifications\Messages\WhatsAppMessage;
use App\Services\Auth\NotificationOtpSender;
use App\Services\Auth\OtpSender;
use App\Services\Auth\OtpService;
use App\Services\OrderWorkflow;
use App\Support\Roles;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Throwable;

/** Tentatives d'abus : chacune doit échouer (section 5 du document technique). */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, list<string>> codes reçus, par numéro */
    public array $codes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        $this->seed(DatabaseSeeder::class);

        $this->app->instance(OtpSender::class, new class($this->codes) implements OtpSender
        {
            public function __construct(private array &$codes) {}

            public function send(string $phone, string $code): void
            {
                $this->codes[$phone][] = $code;
            }
        });
    }

    private function user(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    /** Demande un code sur la page cliente, puis saisit celui qui a été reçu. */
    private function loginByCode(string $phone): Testable
    {
        $page = Livewire::test(LoginPage::class)->set('phone', $phone)->call('sendCode');

        return $page->set('code', end($this->codes[$phone]))->call('verify');
    }

    private function wrongCode(string $phone): string
    {
        return end($this->codes[$phone]) === '000000' ? '111111' : '000000';
    }

    /* ======================= Connexion par code ======================= */

    /** @return array<string, array{string, string}> */
    public static function passwordAccounts(): array
    {
        return [
            'super administrateur' => ['0190000000', '/admin'],
            'comptable' => ['0163000003', '/admin'],
            'restaurant' => ['0166000001', '/partenaire'],
        ];
    }

    #[DataProvider('passwordAccounts')]
    public function test_a_code_never_opens_an_account_protected_by_a_password(string $phone, string $space): void
    {
        $this->loginByCode($phone)->assertSet('step', 'phone')->assertHasErrors('phone');

        $this->assertGuest();
        $this->get($space)->assertRedirect($space.'/login');
    }

    public function test_courier_page_refuses_a_staff_account_even_with_a_courier_profile(): void
    {
        $this->user('0162000011')->assignRole(Roles::ADMIN);

        Livewire::test(CourierLoginPage::class)->set('phone', '0162000011')->call('sendCode')->assertSet('step', 'code');

        $this->assertArrayNotHasKey('0162000011', $this->codes);
    }

    public function test_couriers_still_log_in_with_their_code(): void
    {
        $page = Livewire::test(CourierLoginPage::class)->set('phone', '0162000011')->call('sendCode');
        $page->set('code', end($this->codes['0162000011']))->call('verify')->assertRedirect(route('livreur.tour'));

        $this->assertAuthenticatedAs($this->user('0162000011'));
    }

    public function test_wrong_attempts_do_not_extend_the_life_of_a_code(): void
    {
        $otp = app(OtpService::class);
        $otp->send('0197000001');
        $this->travel(9)->minutes();
        $this->assertFalse($otp->verify('0197000001', $this->wrongCode('0197000001')));
        $this->travel(2)->minutes();

        $this->expectExceptionMessage('Code expiré');
        $otp->verify('0197000001', end($this->codes['0197000001']));
    }

    public function test_a_code_is_destroyed_after_five_wrong_attempts(): void
    {
        $otp = app(OtpService::class);
        $otp->send('0197000001');
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($otp->verify('0197000001', $this->wrongCode('0197000001')));
        }

        $this->expectExceptionMessage('Trop d’essais');
        $otp->verify('0197000001', end($this->codes['0197000001']));
    }

    public function test_one_address_cannot_send_codes_to_endless_numbers(): void
    {
        for ($i = 0; $i < 45; $i++) {
            $last = Livewire::test(LoginPage::class)->set('phone', '01970001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT))->call('sendCode');
        }

        $last->assertHasErrors('phone');
        $this->assertCount(40, $this->codes);
    }

    public function test_courier_page_answers_the_same_for_known_and_unknown_numbers(): void
    {
        $answers = function (string $phone): array {
            $seen = [];
            for ($i = 0; $i < 6; $i++) {
                $page = Livewire::test(CourierLoginPage::class)->set('phone', $phone)->call('sendCode');
                $seen[] = [$page->get('step'), $page->errors()->first('phone')];
            }
            $page = Livewire::test(CourierLoginPage::class)->set('phone', $phone);
            for ($i = 0; $i < 7; $i++) {
                $wrong = isset($this->codes[$phone]) ? $this->wrongCode($phone) : '000000';
                $seen[] = $page->set('code', $wrong)->call('verify')->errors()->first('code');
            }

            return $seen;
        };

        $this->assertSame($answers('0162000011'), $answers('0162999999'));
        $this->assertArrayNotHasKey('0162999999', $this->codes);
    }

    public function test_a_deleted_account_cannot_be_recreated_or_reopened(): void
    {
        User::factory()->create(['phone' => '0197000005', 'is_active' => true])->delete();

        $this->loginByCode('0197000005')->assertHasErrors('phone')->call('register')->assertForbidden();

        $this->assertGuest();
    }

    public function test_a_disabled_customer_is_logged_out_at_once(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user)->get('/compte')->assertOk();
        $user->update(['is_active' => false]);

        $this->get('/compte')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /* ======================= Codes et messages ======================= */

    public function test_login_codes_are_not_readable_in_the_database(): void
    {
        Queue::fake();
        app(NotificationOtpSender::class)->send('0197000001', '482913');

        $raw = (string) DB::table('notification_logs')->where('recipient', '2290197000001')->value('fallback_text');
        $this->assertStringNotContainsString('482913', $raw);
        $this->assertStringContainsString('482913', Crypt::decryptString($raw));
    }

    public function test_production_never_writes_codes_to_the_log_file(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        Log::spy();

        foreach ([
            fn () => (new LogSmsGateway)->send('2290197000001', 'Votre code FaiChap : 482913', 'FaiChap'),
            fn () => (new LogWhatsAppClient)->send('2290197000001', new WhatsAppMessage('x', ['482913'], 'Votre code FaiChap : 482913', 'authentication')),
        ] as $send) {
            try {
                $send();
                $this->fail('Le message aurait dû être refusé.');
            } catch (Throwable $e) {
                $this->assertStringContainsString('configuré', $e->getMessage());
            }
        }

        Log::shouldNotHaveReceived('info');
    }

    /* ======================= Espaces restaurant et admin ======================= */

    public function test_password_attempts_are_limited_per_phone_even_from_many_addresses(): void
    {
        Filament::setCurrentPanel('admin');
        $try = function (string $password, int $address): Testable {
            $this->app['request']->server->set('REMOTE_ADDR', "10.0.0.{$address}");

            return Livewire::withHeaders(['REMOTE_ADDR' => "10.0.0.{$address}"])->test(Login::class)
                ->fillForm(['phone' => '01 90 00 00 00', 'password' => $password])->call('authenticate');
        };

        for ($i = 1; $i <= 10; $i++) {
            cache()->forget('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1')); // comme si l'adresse changeait
            $try('mauvais'.$i, $i);
        }

        cache()->forget('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));
        $try('password', 99)->assertHasFormErrors(['phone']);
        $this->assertGuest();

        $this->travel(16)->minutes();
        $try('password', 99)->assertHasNoFormErrors();
        $this->assertAuthenticated();
    }

    public function test_a_suspended_partner_no_longer_follows_orders(): void
    {
        $user = $this->user('0166000001');
        $this->actingAs($user)->getJson('/partenaire-alertes')->assertOk();
        $user->partner->update(['status' => PartnerStatus::Suspendu]);

        $this->actingAs($user->fresh())->getJson('/partenaire-alertes')->assertForbidden();
    }

    public function test_a_restaurant_cannot_open_another_restaurants_order_nor_the_admin(): void
    {
        $user = $this->user('0166000001');
        $other = SubOrder::where('partner_id', '!=', $user->partner_id)->firstOrFail();

        $this->actingAs($user)->get('/partenaire/sub-orders/'.$other->id)->assertNotFound();
        $this->get('/admin')->assertForbidden();
    }

    public function test_a_php_file_disguised_as_a_photo_is_never_stored(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('partenaire');
        $this->actingAs($this->user('0166000001'));
        $product = Product::where('slug', 'chawarma-poulet')->firstOrFail();
        $photo = UploadedFile::fake()->image('a.jpg', 1200, 1200);
        $image = file_get_contents($photo->getRealPath());

        foreach (['plat.php', 'plat.phtml', 'plat.php.jpg'] as $name) {
            try {
                Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
                    ->fillForm(['photo' => UploadedFile::fake()->createWithContent($name, $image.'<?php echo 1;')])->call('save');
            } catch (Throwable) {
                // Refus par une exception : c'est aussi un refus.
            }
        }

        $this->assertSame([], array_values(preg_grep('/\.(php\d?|phtml|phar)(\.|$)/i', Storage::disk('public')->allFiles())));
    }

    public function test_weak_passwords_are_refused_and_access_changes_are_logged(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = $this->user('0190000000');
        $this->actingAs($admin);
        $accountant = $this->user('0163000003');
        $page = fn () => Livewire::test(EditUser::class, ['record' => $accountant->getRouteKey()]);

        $this->assertTrue($accountant->hasRole(Roles::COMPTABLE));
        $page()->fillForm(['password' => '1234'])->call('save')->assertHasFormErrors(['password']);
        $page()->fillForm(['password' => 'Natitingou2026', 'roles' => Role::findByName(Roles::COMMERCIAL)->id])->call('save')->assertHasNoFormErrors();

        $entry = Activity::where('log_name', 'utilisateurs')->latest('id')->firstOrFail();
        $this->assertTrue($entry->causer->is($admin));
        $this->assertSame([Roles::COMPTABLE], $entry->properties['avant']['profil']);
        $this->assertSame([Roles::COMMERCIAL], $entry->properties['après']['profil']);
        $this->assertSame([Roles::COMMERCIAL], $accountant->fresh()->roles->pluck('name')->all());
        $this->assertSame('masqué', $entry->properties['après']['mot_de_passe']);
        $this->assertStringNotContainsString('$2y$', $entry->properties->toJson());
    }

    public function test_an_account_created_in_the_admin_gets_its_role_and_can_log_in(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->user('0190000000'));

        Livewire::test(CreateUser::class)->fillForm([
            'name' => 'Nouvelle recrue', 'phone' => '01 97 00 00 09', 'password' => 'Natitingou2026',
            'is_active' => true, 'roles' => Role::findByName(Roles::OPERATIONS)->id,
        ])->call('create')->assertHasNoFormErrors();

        $user = $this->user('0197000009');
        $this->assertSame([Roles::OPERATIONS], $user->roles->pluck('name')->all());
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue(Activity::where('log_name', 'utilisateurs')->where('description', 'Compte créé')->exists());
    }

    public function test_a_restaurant_changes_its_own_password_with_the_current_one(): void
    {
        Filament::setCurrentPanel('partenaire');
        $user = $this->user('0166000001');
        $this->actingAs($user)->get('/partenaire/profile')->assertOk()->assertSee('Mon mot de passe');
        $change = fn (string $current) => Livewire::test(EditPassword::class)
            ->fillForm(['password' => 'Natitingou2026'])
            ->fillForm(['passwordConfirmation' => 'Natitingou2026', 'currentPassword' => $current])
            ->call('save');

        $change('mauvais')->assertHasFormErrors(['currentPassword']);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $change('password')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('Natitingou2026', $user->fresh()->password));
    }

    /* ======================= Argent et stock ======================= */

    /** Commande payée par Mobile Money, dont la référence attend d'être vérifiée. */
    private function orderToVerify(): Order
    {
        $order = Order::whereHas('payments', fn ($q) => $q->where('method', '!=', PaymentMethod::Especes))
            ->whereHas('subOrders', fn ($q) => $q->where('status', SubOrderStatus::EnAttente))
            ->whereNull('cancelled_at')->firstOrFail();
        $order->payments()->update(['status' => PaymentStatus::EnVerification, 'amount' => $order->total]);
        $order->update(['payment_status' => PaymentStatus::EnVerification]);

        return $order;
    }

    public function test_those_who_handle_orders_cannot_validate_payments_nor_refund(): void
    {
        Filament::setCurrentPanel('admin');
        $order = $this->orderToVerify();

        foreach (['0163000001', '0163000002'] as $phone) { // opérations, commercial
            $this->actingAs($this->user($phone));
            Livewire::test(ViewOrder::class, ['record' => $order->id])
                ->assertActionHidden('confirmPayment')->assertActionHidden('rejectPayment')->assertActionVisible('cancel');
        }

        // Même en appelant l'action directement, sans passer par le bouton.
        try {
            Livewire::test(ViewOrder::class, ['record' => $order->id])->call('mountAction', 'confirmPayment')->call('callMountedAction');
        } catch (Throwable) {
        }
        $this->assertSame(PaymentStatus::EnVerification, $order->fresh()->payment_status);

        $order->payments()->update(['status' => PaymentStatus::Reussi]);
        $order->update(['payment_status' => PaymentStatus::Reussi]);
        app(OrderWorkflow::class)->cancel($order, 'Client injoignable');
        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionHidden('refund');
    }

    public function test_the_accountant_validates_and_refunds_but_does_not_run_orders(): void
    {
        Filament::setCurrentPanel('admin');
        $order = $this->orderToVerify();
        $order->update(['landmark' => 'Derrière la pharmacie']);
        $sub = $order->subOrders()->where('status', SubOrderStatus::EnAttente)->first();
        $accountant = $this->user('0163000003');
        $this->actingAs($accountant)->get('/admin/orders/'.$order->id)->assertOk()
            ->assertSee($order->customer_name)->assertDontSee('Derrière la pharmacie');

        $page = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);
        $page()->assertActionHidden('cancel')->assertActionHidden('adjustFee')->assertActionHidden('assignCourier')
            ->callAction('confirmPayment')->assertHasNoActionErrors();
        $this->assertSame(PaymentStatus::Reussi, $order->fresh()->payment_status);
        Livewire::test(SubOrdersRelationManager::class, ['ownerRecord' => $order, 'pageClass' => ViewOrder::class])
            ->assertCanSeeTableRecords([$sub])->assertActionDoesNotExist(TestAction::make('accept')->table($sub));

        // Annulée par les opérations : le comptable est prévenu et rend la somme exacte.
        $paid = $order->fresh()->total;
        app(OrderWorkflow::class)->cancel($order->fresh(), 'Client injoignable', $this->user('0163000001'));
        $this->assertTrue($accountant->notifications()->get()->contains(fn ($n) => $n->data['title'] === 'Remboursement à faire : '.$order->reference));
        $this->assertFalse($this->user('0163000001')->notifications()->get()->contains(fn ($n) => str_starts_with($n->data['title'], 'Remboursement')));
        Livewire::test(AlertesATraiter::class)->assertSee('Remboursement à faire')->assertSee($order->reference);

        $page()->mountAction('refund')->assertActionDataSet(['amount' => $paid])->setActionData(['reason' => 'Annulée'])->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame(PaymentStatus::Rembourse, $order->fresh()->payment_status);
        Livewire::test(AlertesATraiter::class)->assertDontSee('Remboursement à faire');
    }

    public function test_a_double_tap_does_not_give_flash_stock_back_twice(): void
    {
        $sub = SubOrder::where('status', SubOrderStatus::EnAttente)->whereHas('items')->firstOrFail();
        $item = $sub->items()->first();
        $flash = FlashSale::create([
            'product_id' => $item->product_id, 'flash_price' => 100, 'stock' => 20, 'sold' => 10,
            'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_active' => true,
        ]);
        $item->update(['flash_sale_id' => $flash->id, 'quantity' => 2]);

        // Deux téléphones ont la commande ouverte au même moment.
        [$first, $second] = [SubOrder::with('order')->find($sub->id), SubOrder::with('order')->find($sub->id)];
        app(OrderWorkflow::class)->refuse($first, 'Rupture de stock');

        try {
            app(OrderWorkflow::class)->refuse($second, 'Rupture de stock');
            $this->fail('Le second refus aurait dû être bloqué.');
        } catch (WorkflowException) {
        }

        $this->assertSame(8, $flash->fresh()->sold);
    }

    public function test_a_payment_already_rejected_cannot_be_confirmed_from_an_old_screen(): void
    {
        $order = Order::whereHas('payments')->firstOrFail();
        $order->payments()->update(['status' => PaymentStatus::EnVerification]);
        $order->update(['payment_status' => PaymentStatus::EnVerification]);
        [$first, $second] = [Order::with('payments')->find($order->id), Order::with('payments')->find($order->id)];
        app(OrderWorkflow::class)->rejectPayment($first, 'Transaction introuvable');

        $this->expectException(WorkflowException::class);
        app(OrderWorkflow::class)->confirmPayment($second);
    }

    public function test_an_absurd_position_is_refused_in_the_cart(): void
    {
        Livewire::test(CartPage::class)->set('latitude', 999999.0)->set('longitude', -50.0)
            ->call('placeOrder')->assertHasErrors(['latitude', 'longitude']);
    }

    /* ======================= Serveur et navigateur ======================= */

    public function test_push_subscriptions_only_accept_browser_push_services(): void
    {
        $this->actingAs($this->user('0166000001'));
        $subscribe = fn (string $endpoint) => $this->postJson('/push/abonnement', ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'x', 'auth' => 'y']]);

        foreach (['https://192.168.1.1/x', 'https://localhost/x', 'https://fcm.googleapis.com.pirate.bj/x', 'https://pirate.bj/fcm.googleapis.com/', 'https://a@pirate.bj/push.apple.com/'] as $bad) {
            $subscribe($bad)->assertUnprocessable();
        }
        foreach (['https://fcm.googleapis.com/fcm/send/a', 'https://updates.push.services.mozilla.com/wpush/v2/a', 'https://web.push.apple.com/a', 'https://wns2-par02p.notify.windows.com/w/?token=a'] as $good) {
            $subscribe($good)->assertOk();
        }
    }

    public function test_every_page_carries_the_protection_headers(): void
    {
        foreach (['/', '/admin/login', '/partenaire/login', '/livreur/connexion', '/page-inconnue'] as $url) {
            $response = $this->get($url);
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        }
    }
}
