<?php

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Enums\OrderSource;
use App\Enums\ServiceType;
use App\Jobs\SendSmsIfWhatsAppUndelivered;
use App\Models\Courier;
use App\Models\DeliveryZone;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppClient;
use App\Notifications\Clients\ClientMessage;
use App\Notifications\Messages\WhatsAppMessage;
use App\Notifications\OtpCodeNotification;
use App\Notifications\PartnerReminderSms;
use App\Notifications\SmsSender;
use App\Notifications\TeamNotification;
use App\Services\Auth\OtpService;
use App\Services\Cart\Cart;
use App\Services\DeliveryWorkflow;
use App\Services\OrderPlacement;
use App\Services\OrderWorkflow;
use App\Support\Phone;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use NotificationChannels\WebPush\WebPushChannel;
use RuntimeException;
use Tests\TestCase;

/** Plan de notifications de la section 4.6 : qui reçoit quoi, par quel canal, avec quel repli. */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        $this->seed(DatabaseSeeder::class);
    }

    private function placeOrder(string $method = 'mtn_momo'): Order
    {
        app(Cart::class)->add(Product::where('slug', 'chawarma-poulet')->first());
        app(Cart::class)->add(Product::where('slug', 'jus-de-bissap-50-cl')->first());

        return app(OrderPlacement::class)->place([
            'customer_name' => 'Awa Kora',
            'customer_phone' => '01 64 77 77 77',
            'delivery_zone_id' => DeliveryZone::first()->id,
            'landmark' => 'Marché',
            'payment_method' => $method,
            'accept_terms' => true,
        ]);
    }

    /** @return Collection<int, ClientMessage> */
    private function clientMessages(string $phone)
    {
        $found = collect();
        Notification::assertSentOnDemand(ClientMessage::class, function (ClientMessage $n, array $channels, AnonymousNotifiable $to) use ($phone, $found) {
            if (($to->routes['whatsapp'] ?? null) === $phone || ($to->routes['whatsapp'] ?? null) === Phone::format($phone) || Phone::normalize((string) ($to->routes['whatsapp'] ?? '')) === $phone) {
                $found->push($n);
            }

            return true;
        });

        return $found;
    }

    /* ======================= Qui reçoit quoi ======================= */

    public function test_new_order_alerts_each_restaurant_on_site_and_push(): void
    {
        Notification::fake();
        $order = $this->placeOrder();

        foreach ($order->subOrders as $sub) {
            $partnerUser = User::where('partner_id', $sub->partner_id)->first();
            Notification::assertSentTo($partnerUser, TeamNotification::class, function (TeamNotification $n, array $channels) use ($order) {
                return $n->kind === 'nouvelle_commande'
                    && str_contains($n->title, $order->reference)
                    && $channels === ['database', WebPushChannel::class];
            });
        }
    }

    public function test_client_is_told_on_whatsapp_at_each_key_step(): void
    {
        Notification::fake();
        $order = $this->placeOrder();
        $orders = app(OrderWorkflow::class);
        $deliveries = app(DeliveryWorkflow::class);

        foreach ($order->subOrders as $sub) {
            $orders->accept($sub, 15);
        }
        $deliveries->assign($order->delivery, Courier::where('is_active', true)->first());
        $orders->confirmPayment($order->refresh()->fresh()); // paiement en attente → validé par FaiChap

        $events = $this->clientMessages('0164777777')->map->event->all();
        $this->assertContains('commande_confirmee', $events);
        $this->assertContains('livreur_affecte', $events);
        $this->assertContains('paiement_confirme', $events);

        // Le livreur reçoit sa course en push (notification persistante).
        Notification::assertSentTo($order->delivery->refresh()->courier->user, TeamNotification::class,
            fn (TeamNotification $n, array $channels) => $n->kind === 'course_proposee' && $n->urgent && in_array(WebPushChannel::class, $channels, true));
    }

    public function test_cancellation_reaches_client_restaurants_and_courier(): void
    {
        Notification::fake();
        $order = $this->placeOrder();
        app(DeliveryWorkflow::class)->assign($order->delivery, Courier::where('is_active', true)->first());
        app(OrderWorkflow::class)->cancel($order->refresh(), 'Client injoignable');

        $this->assertContains('annulee', $this->clientMessages('0164777777')->map->event->all());
        $partnerUser = User::where('partner_id', $order->subOrders->first()->partner_id)->first();
        Notification::assertSentTo($partnerUser, TeamNotification::class, fn ($n) => $n->kind === 'annulation');
        Notification::assertSentTo($order->delivery->refresh()->courier->user, TeamNotification::class, fn ($n) => $n->kind === 'annulation');
    }

    public function test_partial_refusal_tells_the_client_the_new_total(): void
    {
        Notification::fake();
        $order = $this->placeOrder();
        $sub = $order->subOrders->first();
        app(OrderWorkflow::class)->refuse($sub, 'Rupture de stock');

        $message = $this->clientMessages('0164777777')->firstWhere('event', 'refus_partiel');
        $this->assertNotNull($message);
        $this->assertStringContainsString($sub->partner->name, $message->text());
        $this->assertStringContainsString(number_format($order->refresh()->total, 0, ',', ' '), $message->text());
    }

    public function test_silent_partner_gets_an_sms_reminder(): void
    {
        Notification::fake();
        $order = $this->placeOrder();
        $order->subOrders()->update(['created_at' => now()->subMinutes(30)]);

        Artisan::call('faichap:check-partner-responses');

        Notification::assertSentOnDemand(PartnerReminderSms::class, fn ($n, $channels, $to) => $channels === [SmsChannel::class] && filled($to->routes['sms']));
    }

    public function test_manual_course_sends_the_tracking_link(): void
    {
        Notification::fake();
        app(DeliveryWorkflow::class)->createManual([
            'customer_name' => 'M. Sika', 'customer_phone' => '0167000001', 'source' => OrderSource::Telephone,
            'service_type' => ServiceType::Colis, 'pickup_location' => 'Gare', 'destination' => 'Winkè', 'price' => 1000,
        ]);

        $message = $this->clientMessages('0167000001')->firstWhere('event', 'lien_suivi_course');
        $this->assertNotNull($message);
        $this->assertStringContainsString('/suivi/', $message->text());
    }

    public function test_client_who_prefers_sms_is_not_sent_whatsapp(): void
    {
        Notification::fake();
        $user = User::where('phone', '0164000001')->first();
        $user->notificationPreferences()->create(['channel' => NotificationChannel::Whatsapp, 'enabled' => false]);
        $this->actingAs($user);

        app(Cart::class)->add(Product::where('slug', 'frites')->first());
        $order = app(OrderPlacement::class)->place([
            'customer_name' => $user->name, 'customer_phone' => $user->phone, 'delivery_zone_id' => DeliveryZone::first()->id,
            'landmark' => 'Marché', 'payment_method' => 'especes', 'accept_terms' => true,
        ], $user);
        app(OrderWorkflow::class)->accept($order->subOrders->first(), 10);

        Notification::assertSentOnDemand(ClientMessage::class, fn (ClientMessage $n, array $channels) => $channels === [SmsChannel::class]);
    }

    /* ======================= Canaux, journal, repli ======================= */

    public function test_whatsapp_send_is_logged_with_cost_and_falls_back_to_sms_if_undelivered(): void
    {
        Queue::fake();
        Notification::route('whatsapp', '01 64 77 77 77')->route('sms', '01 64 77 77 77')
            ->notifyNow(new ClientMessage('livree', ['name' => 'Awa', 'ref' => 'FC-9999']));

        $log = NotificationLog::where('channel', NotificationChannel::Whatsapp)->latest('id')->first();
        $this->assertSame(NotificationDeliveryStatus::Envoyee, $log->status);
        $this->assertSame('2290164777777', $log->recipient);
        $this->assertEquals(0.004, (float) $log->estimated_cost);
        $this->assertStringContainsString('FC-9999', $log->fallback_text);
        Queue::assertPushed(SendSmsIfWhatsAppUndelivered::class, fn ($job) => $job->logId === $log->id && $job->delay !== null);

        // Toujours pas délivré après le délai → SMS de repli, une seule fois.
        app(SendSmsIfWhatsAppUndelivered::class, ['logId' => $log->id])->handle(app(SmsSender::class));
        app(SendSmsIfWhatsAppUndelivered::class, ['logId' => $log->id])->handle(app(SmsSender::class));

        $sms = NotificationLog::where('fallback_of_id', $log->id)->get();
        $this->assertCount(1, $sms);
        $this->assertSame(NotificationChannel::Sms, $sms->first()->channel);
        $this->assertSame('XOF', $sms->first()->cost_currency);
    }

    public function test_no_sms_when_whatsapp_was_delivered(): void
    {
        Queue::fake();
        Notification::route('whatsapp', '0164777777')->notifyNow(new ClientMessage('livree', ['name' => 'Awa', 'ref' => 'FC-1']));
        $log = NotificationLog::latest('id')->first();
        $log->update(['status' => NotificationDeliveryStatus::Delivree]);

        app(SendSmsIfWhatsAppUndelivered::class, ['logId' => $log->id])->handle(app(SmsSender::class));

        $this->assertFalse(NotificationLog::where('fallback_of_id', $log->id)->exists());
    }

    public function test_whatsapp_failure_falls_back_to_sms_immediately(): void
    {
        $this->app->instance(WhatsAppClient::class, new class implements WhatsAppClient
        {
            public function send(string $phone, WhatsAppMessage $message): string
            {
                throw new RuntimeException('Numéro non WhatsApp');
            }
        });

        Notification::route('whatsapp', '0164777777')->notifyNow(new ClientMessage('livree', ['name' => 'Awa', 'ref' => 'FC-2']));

        $whatsapp = NotificationLog::where('channel', NotificationChannel::Whatsapp)->latest('id')->first();
        $this->assertSame(NotificationDeliveryStatus::Echouee, $whatsapp->status);
        $this->assertSame('Numéro non WhatsApp', $whatsapp->error);
        $this->assertTrue(NotificationLog::where('fallback_of_id', $whatsapp->id)->where('channel', NotificationChannel::Sms)->exists());
    }

    public function test_otp_codes_go_through_the_whatsapp_authentication_template(): void
    {
        Queue::fake(); // la vérification de délivrance (repli SMS) part en différé
        app(OtpService::class)->send('0164777777');

        $log = NotificationLog::latest('id')->first();
        $this->assertSame(NotificationChannel::Whatsapp, $log->channel);
        $this->assertSame(OtpCodeNotification::class, $log->notification);
        $this->assertMatchesRegularExpression('/Votre code FaiChap : \d{6}/', $log->fallback_text);
    }

    public function test_whatsapp_template_parameters_follow_the_text_order(): void
    {
        $message = new ClientMessage('livreur_affecte', ['name' => 'Awa', 'ref' => 'FC-7', 'courier' => 'Koffi', 'url' => 'https://x/suivi/a']);

        $this->assertSame(['Awa', 'Koffi', 'FC-7', 'https://x/suivi/a'], $message->params());
        $this->assertSame('faichap_livreur_affecte', $message->toWhatsApp(new AnonymousNotifiable)->template);
        $this->assertSame('Bonjour Awa, Koffi est votre livreur pour la commande FC-7. Suivi : https://x/suivi/a — FaiChap', $message->text());
    }

    /* ======================= Webhook WhatsApp ======================= */

    public function test_whatsapp_webhook_requires_a_valid_signature_and_updates_status(): void
    {
        config(['faichap.notifications.whatsapp.app_secret' => 'secret-test', 'faichap.notifications.whatsapp.verify_token' => 'jeton']);
        $log = NotificationLog::create([
            'notification' => 'x', 'channel' => NotificationChannel::Whatsapp, 'recipient' => '2290164777777',
            'status' => NotificationDeliveryStatus::Envoyee, 'provider_message_id' => 'wamid.ABC',
        ]);

        $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=jeton&hub_challenge=42')->assertOk()->assertSee('42');
        $this->get('/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=faux&hub_challenge=42')->assertForbidden();

        $payload = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [
            ['id' => 'wamid.ABC', 'status' => 'read'],
            ['id' => 'wamid.ABC', 'status' => 'delivered'], // arrivé en retard : ignoré
        ]]]]]]]);

        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=faux'], $payload)->assertForbidden();
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'secret-test'),
        ], $payload)->assertOk();

        $this->assertSame(NotificationDeliveryStatus::Lue, $log->refresh()->status);
        $this->assertNotNull($log->delivered_at);
    }

    /* ======================= Push et alertes partenaire ======================= */

    public function test_push_subscription_is_stored_for_the_logged_in_user(): void
    {
        $courier = Courier::where('is_active', true)->first()->user;

        $this->actingAs($courier)->postJson('/push/abonnement', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123',
            'keys' => ['p256dh' => 'BPublicKey', 'auth' => 'AuthToken'],
            'contentEncoding' => 'aes128gcm',
        ])->assertOk();

        $this->assertSame(1, $courier->pushSubscriptions()->count());
        $this->postJson('/push/abonnement', ['endpoint' => 'http://insecure'])->assertUnprocessable();
    }

    public function test_partner_alert_counter_only_for_partners(): void
    {
        $order = $this->placeOrder();
        $partnerUser = User::where('partner_id', $order->subOrders->first()->partner_id)->first();

        $this->actingAs($partnerUser)->getJson('/partenaire-alertes')
            ->assertOk()->assertJsonPath('latest', $order->subOrders->firstWhere('partner_id', $partnerUser->partner_id)->id);
    }

    public function test_partner_alert_counter_is_forbidden_for_clients(): void
    {
        $this->actingAs(User::where('phone', '0164000001')->first())->getJson('/partenaire-alertes')->assertForbidden();
    }
}
