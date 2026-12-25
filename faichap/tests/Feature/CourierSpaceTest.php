<?php

namespace Tests\Feature;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopType;
use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Livewire\Courier\AvailabilityToggle;
use App\Livewire\Courier\HistoryPage;
use App\Livewire\Courier\LoginPage;
use App\Livewire\Courier\TourPage;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Services\Auth\OtpSender;
use App\Services\DeliveryWorkflow;
use App\Services\OrderWorkflow;
use App\Support\Phone;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourierSpaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function courierNamed(string $name): Courier
    {
        return Courier::whereHas('user', fn ($q) => $q->where('name', $name))->firstOrFail();
    }

    /** FC-1044 (IB Restaurant, espèces) acceptée par le restaurant puis proposée à Koffi. */
    private function proposedToKoffi(): Delivery
    {
        $order = Order::where('reference', 'FC-1044')->first();
        app(OrderWorkflow::class)->accept($order->subOrders->first(), 20);
        app(DeliveryWorkflow::class)->assign($order->delivery, $this->courierNamed('Koffi A.'));

        return $order->delivery->refresh();
    }

    public function test_only_active_couriers_can_open_the_courier_space(): void
    {
        $this->get('/livreur')->assertRedirect('/livreur/connexion');

        $this->actingAs(User::where('phone', '0190000000')->first())->get('/livreur')->assertForbidden();

        $inactive = $this->courierNamed('Séraphin T.');
        $this->actingAs($inactive->user)->get('/livreur')->assertForbidden();
    }

    public function test_an_open_tour_page_returns_to_login_when_the_session_is_no_longer_a_courier(): void
    {
        $koffi = $this->courierNamed('Koffi A.');
        $html = $this->actingAs($koffi->user)->get('/livreur')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])->map(fn ($s) => html_entity_decode($s, ENT_QUOTES))
            ->first(fn ($s) => json_decode($s, true)['memo']['path'] === 'livreur' && array_key_exists('proposedCount', json_decode($s, true)['data']));
        $this->assertNotNull($snapshot);

        $refresh = function () use ($snapshot) {
            // Chaque requête réelle démarre avec un état Livewire vierge.
            app('livewire')->flushState();

            return $this->withHeaders(['X-Livewire' => '1'])->postJson(app('livewire')->getUpdateUri(), [
                'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => []]]]],
            ]);
        };

        $refresh()->assertOk();

        // Un administrateur se connecte dans un autre onglet du même navigateur.
        $this->actingAs(User::where('phone', '0190000000')->first());
        $refresh()->assertRedirect(route('livreur.login'));

        // Livreur désactivé pendant que sa page est ouverte.
        $koffi->update(['is_active' => false]);
        $this->actingAs($koffi->user->fresh());
        $refresh()->assertRedirect(route('livreur.login'));
    }

    public function test_courier_logs_in_with_a_code_but_unknown_numbers_get_nothing(): void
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

        // Numéro inconnu : même écran, mais aucun code envoyé.
        Livewire::test(LoginPage::class)->set('phone', '01 99 99 99 99')->call('sendCode')->assertSet('step', 'code');
        $this->assertSame([], $sent);

        $koffi = $this->courierNamed('Koffi A.');
        Livewire::test(LoginPage::class)
            ->set('phone', Phone::format($koffi->user->phone))
            ->call('sendCode')
            ->set('code', $sent[$koffi->user->phone])
            ->call('verify')
            ->assertRedirect(route('livreur.tour'));

        $this->assertAuthenticatedAs($koffi->user);
    }

    public function test_full_tour_from_proposal_to_delivery_with_cash(): void
    {
        $delivery = $this->proposedToKoffi();
        $koffi = $this->courierNamed('Koffi A.');
        $this->actingAs($koffi->user);

        $tour = Livewire::test(TourPage::class)->assertSee($delivery->reference)->assertSee('Nouvelle course');

        $tour->call('accept', $delivery->id);
        $this->assertSame(CourierAcceptance::Acceptee, $delivery->refresh()->courier_acceptance);

        // Départ refusé tant que le retrait n'est pas fait.
        $tour->call('depart', $delivery->id)->assertDispatched('toast', error: true);

        $pickup = $delivery->stops()->where('type', DeliveryStopType::Retrait)->first();
        $tour->call('pickUp', $pickup->id)->call('depart', $delivery->id);
        $this->assertSame(DeliveryStatus::EnLivraison, $delivery->refresh()->status);

        $tour->assertSee('À encaisser')->call('complete', $delivery->id);
        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Livree, $delivery->status);
        $this->assertSame(OrderStatus::Terminee, $delivery->order->status);
        $this->assertSame(EarningStatus::Du, $delivery->earning->status);

        Livewire::test(HistoryPage::class)->assertSee($delivery->reference)->assertSee('Reste à vous verser');
    }

    public function test_declining_sends_the_course_back_to_faichap(): void
    {
        $delivery = $this->proposedToKoffi();
        $this->actingAs($this->courierNamed('Koffi A.')->user);

        Livewire::test(TourPage::class)->call('decline', $delivery->id);

        $delivery->refresh();
        $this->assertNull($delivery->courier_id);
        $this->assertSame(DeliveryStatus::AAffecter, $delivery->status);
    }

    public function test_a_courier_cannot_act_on_someone_elses_course(): void
    {
        $delivery = $this->proposedToKoffi();
        $this->actingAs($this->courierNamed('Daniel M.')->user);

        Livewire::test(TourPage::class)->assertDontSee($delivery->reference);

        Livewire::test(TourPage::class)->call('accept', $delivery->id)->assertNotFound();
        Livewire::test(TourPage::class)->call('pickUp', $delivery->stops()->first()->id)->assertNotFound();

        $this->assertSame(CourierAcceptance::Proposee, $delivery->refresh()->courier_acceptance);
    }

    public function test_a_reassigned_stop_appears_for_the_other_courier(): void
    {
        $delivery = $this->proposedToKoffi();
        app(DeliveryWorkflow::class)->respond($delivery, true);
        $daniel = $this->courierNamed('Daniel M.');
        $stop = $delivery->stops()->where('type', DeliveryStopType::Retrait)->first();
        app(DeliveryWorkflow::class)->reassignStop($stop, $daniel);

        $this->actingAs($daniel->user);
        Livewire::test(TourPage::class)
            ->assertSee($delivery->reference)
            ->assertSee('Une étape de cette course vous a été confiée')
            ->call('pickUp', $stop->id);

        $this->assertSame('faite', $stop->refresh()->status->value);
    }

    public function test_incident_report_reaches_the_admin(): void
    {
        $delivery = $this->proposedToKoffi();
        $this->actingAs($this->courierNamed('Koffi A.')->user);

        Livewire::test(TourPage::class)
            ->call('openIncident', $delivery->id)
            ->call('reportIncident')->assertHasErrors(['incidentType'])
            ->set('incidentType', 'adresse_introuvable')
            ->set('incidentDetails', 'Repère introuvable')
            ->call('reportIncident')
            ->assertHasNoErrors();

        $this->assertSame('adresse_introuvable', $delivery->incidents()->first()->type->value);
    }

    public function test_availability_toggle(): void
    {
        $rachidi = $this->courierNamed('Rachidi B.'); // indisponible dans la démo
        $this->actingAs($rachidi->user);

        Livewire::test(AvailabilityToggle::class)->call('toggle')->assertSet('available', true);
        $this->assertTrue($rachidi->refresh()->is_available);
    }
}
