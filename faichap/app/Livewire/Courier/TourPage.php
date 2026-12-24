<?php

namespace App\Livewire\Courier;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopStatus;
use App\Enums\IncidentType;
use App\Exceptions\WorkflowException;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\DeliveryStop;
use App\Services\DeliveryWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Tournée du livreur : courses affectées, retraits, départ, livraison, incidents.
 * Chaque action vérifie que la course (ou l'étape réaffectée) appartient bien au livreur connecté.
 */
#[Layout('layouts.courier')]
#[Title('Mes courses')]
class TourPage extends Component
{
    /** Nombre de courses en attente de réponse : sert à déclencher le son à l'arrivée d'une nouvelle. */
    public int $proposedCount = 0;

    public ?int $incidentFor = null;

    public string $incidentType = '';

    public string $incidentDetails = '';

    private function courier(): Courier
    {
        return auth()->user()->courier;
    }

    /** Courses du livreur, plus celles dont une étape lui a été réaffectée. */
    private function deliveries(): Collection
    {
        $courierId = $this->courier()->id;
        $active = [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation, DeliveryStatus::EnLivraison];

        return Delivery::with(['stops.subOrder.partner', 'stops.partner', 'order', 'incidents'])
            ->whereIn('status', $active)
            ->where(fn (Builder $q) => $q->where('courier_id', $courierId)
                ->orWhereHas('stops', fn ($s) => $s->where('courier_id', $courierId)->where('status', DeliveryStopStatus::EnAttente)))
            ->orderByRaw('courier_acceptance = ? desc', [CourierAcceptance::Proposee->value])
            ->oldest('assigned_at')
            ->get();
    }

    private function ownDelivery(int $id): Delivery
    {
        return Delivery::where('courier_id', $this->courier()->id)->findOrFail($id);
    }

    /** Étape que le livreur peut traiter : réaffectée à lui, ou d'une course qui est la sienne. */
    private function ownStop(int $id): DeliveryStop
    {
        $courierId = $this->courier()->id;

        return DeliveryStop::where(fn (Builder $q) => $q->where('courier_id', $courierId)
            ->orWhere(fn ($q) => $q->whereNull('courier_id')->whereHas('delivery', fn ($d) => $d->where('courier_id', $courierId))))
            ->findOrFail($id);
    }

    private function run(callable $action, string $success): void
    {
        try {
            $action();
            $this->dispatch('toast', text: $success);
        } catch (WorkflowException $e) {
            $this->dispatch('toast', text: $e->getMessage(), error: true);
        }
    }

    public function accept(int $id, DeliveryWorkflow $flow): void
    {
        $this->run(fn () => $flow->respond($this->ownDelivery($id), true, auth()->user()), 'Course acceptée');
    }

    public function decline(int $id, DeliveryWorkflow $flow): void
    {
        $this->run(fn () => $flow->respond($this->ownDelivery($id), false, auth()->user()), 'FaiChap est prévenu : la course sera réaffectée');
    }

    public function pickUp(int $stopId, DeliveryWorkflow $flow): void
    {
        $this->run(fn () => $flow->pickUp($this->ownStop($stopId), auth()->user()), 'Retrait confirmé');
    }

    public function depart(int $id, DeliveryWorkflow $flow): void
    {
        $this->run(fn () => $flow->depart($this->ownDelivery($id), auth()->user()), 'Bonne route !');
    }

    public function complete(int $id, DeliveryWorkflow $flow): void
    {
        $this->run(fn () => $flow->complete($this->ownDelivery($id), auth()->user()), 'Livraison confirmée');
    }

    public function openIncident(int $id): void
    {
        $this->incidentFor = $id;
        $this->reset('incidentType', 'incidentDetails');
    }

    public function reportIncident(DeliveryWorkflow $flow): void
    {
        $this->validate([
            'incidentType' => ['required', 'in:'.implode(',', IncidentType::values())],
            'incidentDetails' => ['nullable', 'string', 'max:500'],
        ], [], ['incidentType' => 'type d’incident']);

        // Incident possible sur sa course ou sur une course dont il fait une étape.
        $delivery = $this->deliveries()->firstWhere('id', $this->incidentFor);
        abort_if($delivery === null, 404);

        $this->run(
            fn () => $flow->reportIncident($delivery, IncidentType::from($this->incidentType), $this->incidentDetails ?: null, auth()->user()),
            'Incident envoyé à FaiChap',
        );
        $this->incidentFor = null;
    }

    public function render()
    {
        $deliveries = $this->deliveries();
        $this->proposedCount = $deliveries->where('courier_id', $this->courier()->id)->where('courier_acceptance', CourierAcceptance::Proposee)->count();

        return view('livewire.courier.tour-page', [
            'deliveries' => $deliveries,
            'courierId' => $this->courier()->id,
            'incidentTypes' => IncidentType::options(),
        ]);
    }

    /** Lien de navigation Google Maps (coordonnées si connues, sinon adresse à Natitingou). */
    public static function mapsUrl(?float $lat, ?float $lng, ?string $address): string
    {
        if ($lat && $lng) {
            return "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}";
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim(($address ?? '').', Natitingou, Bénin', ', '));
    }
}
