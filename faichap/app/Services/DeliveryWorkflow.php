<?php

namespace App\Services;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopStatus;
use App\Enums\DeliveryStopType;
use App\Enums\EarningStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Events\CourierAssigned;
use App\Events\CourierDeclined;
use App\Events\DeliveryCompleted;
use App\Events\IncidentReported;
use App\Events\ManualDeliveryCreated;
use App\Exceptions\WorkflowException;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\DeliveryStop;
use App\Models\Incident;
use App\Models\User;
use App\Support\Phone;
use App\Support\StaffAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transitions d'une course : affectation, réponse du livreur, retraits, départ, livraison,
 * courses manuelles et incidents (sections 3.1, 4.8).
 */
class DeliveryWorkflow
{
    public function __construct(
        private OrderStatusResolver $resolver,
        private CourierEarningCalculator $earnings,
    ) {}

    /* ===================== Affectation ===================== */

    /** FaiChap affecte (ou réaffecte) un livreur à toute la course. Le livreur doit ensuite accepter. */
    public function assign(Delivery $delivery, Courier $courier, ?User $actor = null): Delivery
    {
        $this->guardStatus($delivery, [DeliveryStatus::AAffecter, DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], 'affecter un livreur à');

        if (! $courier->is_active) {
            throw new WorkflowException("{$courier->name} n’est pas un livreur actif.");
        }

        if ($delivery->order && in_array($delivery->order->status, [OrderStatus::Annulee, OrderStatus::Terminee], true)) {
            throw new WorkflowException('La commande liée est terminée ou annulée.');
        }

        DB::transaction(function () use ($delivery, $courier) {
            $delivery->update([
                'courier_id' => $courier->id,
                'courier_acceptance' => CourierAcceptance::Proposee,
                'assigned_at' => now(),
                'accepted_at' => null,
                'status' => $delivery->status === DeliveryStatus::AAffecter ? DeliveryStatus::Affectee : $delivery->status,
            ]);
            // Les étapes restantes suivent le livreur de la course (sauf réaffectation par étape ensuite).
            $delivery->stops()->where('status', DeliveryStopStatus::EnAttente)->update(['courier_id' => null]);
            $this->refreshOrder($delivery);
        });

        $this->log($delivery, $actor, "Livreur affecté : {$courier->name}");
        CourierAssigned::dispatch($delivery);

        return $delivery->refresh();
    }

    /** Réaffectation d'une seule étape à un autre livreur (section 3.1). */
    public function reassignStop(DeliveryStop $stop, Courier $courier, ?User $actor = null): DeliveryStop
    {
        if ($stop->status !== DeliveryStopStatus::EnAttente) {
            throw new WorkflowException('Cette étape est déjà faite.');
        }

        if (! $courier->is_active) {
            throw new WorkflowException("{$courier->name} n’est pas un livreur actif.");
        }

        $stop->update(['courier_id' => $courier->id]);
        $this->log($stop->delivery, $actor, "Étape {$stop->sequence} réaffectée à {$courier->name}");

        return $stop;
    }

    /** Réponse du livreur à une course proposée : accepter ou se déclarer indisponible. */
    public function respond(Delivery $delivery, bool $accept, ?User $actor = null): Delivery
    {
        if ($delivery->courier_acceptance !== CourierAcceptance::Proposee || $delivery->courier_id === null) {
            throw new WorkflowException('Aucune course en attente de réponse.');
        }

        $courierName = $delivery->courier->name;

        if ($accept) {
            $delivery->update(['courier_acceptance' => CourierAcceptance::Acceptee, 'accepted_at' => now()]);
            $this->log($delivery, $actor, "{$courierName} a accepté la course");

            return $delivery->refresh();
        }

        DB::transaction(function () use ($delivery) {
            $hasPickups = $delivery->stops()->where('type', DeliveryStopType::Retrait)->where('status', DeliveryStopStatus::Faite)->exists();
            $delivery->update([
                'courier_id' => null,
                'courier_acceptance' => CourierAcceptance::Refusee,
                'status' => $hasPickups ? DeliveryStatus::EnRecuperation : DeliveryStatus::AAffecter,
            ]);
            $this->refreshOrder($delivery);
        });

        $this->log($delivery, $actor, "{$courierName} est indisponible : course à réaffecter");
        CourierDeclined::dispatch($delivery);
        StaffAlert::send("{$courierName} indisponible pour {$delivery->reference}", 'La course doit être réaffectée.', 'livreurs', url('/admin/deliveries/'.$delivery->id), 'danger');

        return $delivery->refresh();
    }

    /* ===================== Tournée ===================== */

    /** Le livreur a récupéré les produits à une étape de retrait. */
    public function pickUp(DeliveryStop $stop, ?User $actor = null): DeliveryStop
    {
        // Relire la course et la sous-commande : leur état a pu changer depuis le chargement de l'étape.
        $stop->load(['delivery', 'subOrder.partner']);
        $delivery = $stop->delivery;
        $this->guardStatus($delivery, [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], 'récupérer les produits de');
        $this->guardAccepted($delivery);

        if ($stop->type !== DeliveryStopType::Retrait || $stop->status !== DeliveryStopStatus::EnAttente) {
            throw new WorkflowException('Cette étape n’est pas un retrait en attente.');
        }

        $sub = $stop->subOrder;
        if ($sub && ! in_array($sub->status, [SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation, SubOrderStatus::Prete], true)) {
            throw new WorkflowException("{$sub->partner->name} n’a pas encore accepté cette commande.");
        }

        DB::transaction(function () use ($stop, $sub, $delivery) {
            $stop->update(['status' => DeliveryStopStatus::Faite, 'completed_at' => now()]);
            $sub?->update(['status' => SubOrderStatus::Recuperee, 'picked_up_at' => now()]);
            $delivery->update(['status' => DeliveryStatus::EnRecuperation]);
            $this->refreshOrder($delivery);
        });

        $this->log($delivery, $actor, 'Produits récupérés : '.($stop->partner?->name ?? $stop->address));

        return $stop->refresh();
    }

    /** Départ en livraison : uniquement quand tous les retraits sont faits. */
    public function depart(Delivery $delivery, ?User $actor = null): Delivery
    {
        $this->guardStatus($delivery, [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], 'faire partir');
        $this->guardAccepted($delivery);

        $pending = $delivery->stops()->where('type', DeliveryStopType::Retrait)->where('status', DeliveryStopStatus::EnAttente)->count();
        if ($pending > 0) {
            throw new WorkflowException("Il reste {$pending} point(s) de retrait à récupérer avant de partir.");
        }

        DB::transaction(function () use ($delivery) {
            $delivery->update(['status' => DeliveryStatus::EnLivraison, 'departed_at' => now()]);
            $this->refreshOrder($delivery);
        });

        $this->log($delivery, $actor, 'Départ en livraison');

        return $delivery->refresh();
    }

    /**
     * Livraison confirmée : clôture la course, encaisse le paiement à la livraison
     * et fige la rémunération du livreur.
     */
    public function complete(Delivery $delivery, ?User $actor = null): Delivery
    {
        $this->guardStatus($delivery, [DeliveryStatus::EnLivraison], 'confirmer la livraison de');

        DB::transaction(function () use ($delivery) {
            $now = now();
            $delivery->stops()->where('type', DeliveryStopType::Livraison)->update(['status' => DeliveryStopStatus::Faite, 'completed_at' => $now]);
            $delivery->update(['status' => DeliveryStatus::Livree, 'delivered_at' => $now]);

            $this->collectCashPayment($delivery);

            if ($delivery->order) {
                $delivery->order->update(['delivered_at' => $now]);
            }

            if ($delivery->courier_id && ! $delivery->earning()->exists()) {
                $delivery->earning()->create([
                    'courier_id' => $delivery->courier_id,
                    'amount' => $this->earnings->calculate($delivery),
                    'rule' => $this->earnings->rule(),
                    'status' => EarningStatus::Du,
                ]);
            }

            $this->refreshOrder($delivery);
        });

        $this->log($delivery, $actor, 'Livraison confirmée');
        DeliveryCompleted::dispatch($delivery);

        return $delivery->refresh();
    }

    /* ===================== Courses manuelles ===================== */

    /**
     * Course créée par FaiChap après un appel ou un message WhatsApp (sans commande sur le site).
     *
     * @param  array{customer_name:string, customer_phone:string, source:OrderSource|string, service_type:ServiceType|string,
     *               pickup_location:string, destination:string, package_description?:?string, price:int,
     *               amount_to_collect?:?int, courier_id?:?int}  $data
     */
    public function createManual(array $data, ?User $actor = null): Delivery
    {
        if ((int) $data['price'] < 0) {
            throw new WorkflowException('Le prix de la course ne peut pas être négatif.');
        }

        $delivery = DB::transaction(function () use ($data, $actor) {
            $delivery = Delivery::create([
                'reference' => 'TMP-'.Str::uuid(),
                'source' => $data['source'],
                'service_type' => $data['service_type'],
                'status' => DeliveryStatus::AAffecter,
                'customer_name' => $data['customer_name'],
                'customer_phone' => Phone::normalize($data['customer_phone']),
                'pickup_location' => $data['pickup_location'],
                'destination' => $data['destination'],
                'package_description' => $data['package_description'] ?? null,
                'price' => (int) $data['price'],
                'amount_to_collect' => (int) ($data['amount_to_collect'] ?? $data['price']),
                'created_by' => $actor?->id,
            ]);
            // Référence définitive dérivée de l'identifiant : unique sans risque de collision.
            $delivery->update(['reference' => 'CRS-M'.str_pad((string) $delivery->id, 4, '0', STR_PAD_LEFT)]);
            $delivery->stops()->create(['sequence' => 1, 'type' => DeliveryStopType::Retrait, 'address' => $data['pickup_location']]);
            $delivery->stops()->create(['sequence' => 2, 'type' => DeliveryStopType::Livraison, 'address' => $data['destination']]);
            $delivery->trackingLink()->create();

            return $delivery;
        });

        ManualDeliveryCreated::dispatch($delivery);
        $this->log($delivery, $actor, 'Course manuelle créée ('.($delivery->source->getLabel()).')');

        if (! empty($data['courier_id'])) {
            $this->assign($delivery, Courier::findOrFail($data['courier_id']), $actor);
        }

        return $delivery->refresh();
    }

    /** Annulation d'une course manuelle (une course de commande s'annule avec sa commande). */
    public function cancelManual(Delivery $delivery, string $reason, ?User $actor = null): Delivery
    {
        if (! $delivery->isManual()) {
            throw new WorkflowException('Cette course dépend d’une commande : annulez la commande.');
        }

        $this->guardStatus($delivery, [DeliveryStatus::AAffecter, DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], 'annuler');

        if (trim($reason) === '') {
            throw new WorkflowException('Le motif d’annulation est obligatoire.');
        }

        $delivery->update(['status' => DeliveryStatus::Annulee, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
        $this->log($delivery, $actor, 'Course annulée : '.$reason);

        return $delivery->refresh();
    }

    /* ===================== Incidents ===================== */

    public function reportIncident(Delivery $delivery, IncidentType $type, ?string $details, ?User $actor = null): Incident
    {
        if ($delivery->status === DeliveryStatus::Annulee) {
            throw new WorkflowException('La course est annulée.');
        }

        $incident = $delivery->incidents()->create([
            'courier_id' => $actor?->courier?->id ?? $delivery->courier_id,
            'type' => $type,
            'details' => $details,
            'status' => IncidentStatus::Ouvert,
        ]);

        $this->log($delivery, $actor, 'Incident signalé : '.$type->getLabel());
        IncidentReported::dispatch($incident);
        StaffAlert::send("Incident sur {$delivery->reference} : {$type->getLabel()}", (string) $details, 'livreurs', url('/admin/incidents'), 'danger');

        return $incident;
    }

    public function resolveIncident(Incident $incident, string $resolution, ?User $actor = null): Incident
    {
        if ($incident->status === IncidentStatus::Resolu) {
            throw new WorkflowException('Cet incident est déjà résolu.');
        }

        $incident->update([
            'status' => IncidentStatus::Resolu,
            'resolution' => $resolution,
            'resolved_by' => $actor?->id,
            'resolved_at' => now(),
        ]);

        return $incident;
    }

    /* ===================== Outils internes ===================== */

    /** Paiement à la livraison : le livreur a encaissé, le paiement devient « réussi ». */
    private function collectCashPayment(Delivery $delivery): void
    {
        $order = $delivery->order;

        if ($order) {
            if ($order->payment_method !== PaymentMethod::Especes || $order->payment_status === PaymentStatus::Reussi) {
                return;
            }
            $order->payments()->firstOrCreate(['idempotency_key' => 'cash-'.$order->reference], [
                'gateway' => 'cash',
                'method' => PaymentMethod::Especes,
                'amount' => $order->total,
                'status' => PaymentStatus::Reussi,
                'confirmed_at' => now(),
            ]);
            $order->update(['payment_status' => PaymentStatus::Reussi]);

            return;
        }

        if ($delivery->amount_to_collect > 0) {
            $delivery->payments()->firstOrCreate(['idempotency_key' => 'cash-'.$delivery->reference], [
                'gateway' => 'cash',
                'method' => PaymentMethod::Especes,
                'amount' => $delivery->amount_to_collect,
                'status' => PaymentStatus::Reussi,
                'confirmed_at' => now(),
            ]);
        }
    }

    private function refreshOrder(Delivery $delivery): void
    {
        if ($delivery->order) {
            $this->resolver->refresh($delivery->order);
        }
    }

    /** @param  list<DeliveryStatus>  $allowed */
    private function guardStatus(Delivery $delivery, array $allowed, string $verb): void
    {
        if (! in_array($delivery->status, $allowed, true)) {
            throw new WorkflowException("Impossible de {$verb} la course {$delivery->reference} : elle est « {$delivery->status->getLabel()} ».");
        }
    }

    private function guardAccepted(Delivery $delivery): void
    {
        if ($delivery->courier_id === null) {
            throw new WorkflowException('Aucun livreur n’est affecté à cette course.');
        }

        if ($delivery->courier_acceptance !== CourierAcceptance::Acceptee) {
            throw new WorkflowException('Le livreur doit d’abord accepter la course.');
        }
    }

    private function log(Delivery $delivery, ?User $actor, string $description): void
    {
        activity('courses')->performedOn($delivery)->causedBy($actor)->log($description);
    }
}
