<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Events\PaymentConfirmed;
use App\Events\PaymentRejected;
use App\Events\SubOrderRefused;
use App\Exceptions\WorkflowException;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\StaffAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Transitions d'une commande et de ses sous-commandes (une par restaurant).
 * Chaque méthode verrouille la commande, relit et vérifie son état de départ, agit dans la même transaction,
 * puis recalcule le statut global avec OrderStatusResolver. Un double appui, ou deux personnes en même temps,
 * ne peuvent donc pas rembourser deux fois ni rendre deux fois un stock.
 */
class OrderWorkflow
{
    public function __construct(
        private OrderStatusResolver $resolver,
        private DeliveryFeeCalculator $fees,
    ) {}

    /* ===================== Actions du restaurant ===================== */

    /** Le restaurant accepte et annonce son temps de préparation. */
    public function accept(SubOrder $sub, int $prepMinutes, ?User $actor = null): SubOrder
    {
        if ($prepMinutes < 1 || $prepMinutes > 240) {
            throw new WorkflowException('Le temps de préparation doit être compris entre 1 et 240 minutes.');
        }

        return $this->transition($sub, [SubOrderStatus::EnAttente], 'accepter', $actor, 'a accepté la commande', fn () => $sub->update([
            'status' => SubOrderStatus::Acceptee,
            'prep_minutes' => $prepMinutes,
            'accepted_at' => now(),
        ]));
    }

    /**
     * Le restaurant refuse : motif obligatoire, alerte à FaiChap.
     * Ses produits sortent de la commande et les montants sont recalculés.
     */
    public function refuse(SubOrder $sub, string $reason, ?User $actor = null): SubOrder
    {
        if (trim($reason) === '') {
            throw new WorkflowException('Le motif du refus est obligatoire.');
        }

        $from = [SubOrderStatus::EnAttente, SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation];
        $this->transition($sub, $from, 'refuser', $actor, 'a refusé la commande : '.$reason, function () use ($sub, $reason) {
            $sub->update([
                'status' => SubOrderStatus::Refusee,
                'refusal_reason' => $reason,
                'refused_at' => now(),
            ]);

            // Stock de vente flash rendu, étape de retrait chez ce restaurant supprimée.
            $this->releaseFlashStock($sub->items()->get());
            $sub->order->delivery?->stops()->where('sub_order_id', $sub->id)->delete();

            $this->recalculate($sub->order->fresh());
        });

        SubOrderRefused::dispatch($sub);
        StaffAlert::send(
            "{$sub->partner->name} refuse {$sub->order->reference}",
            'Motif : '.$reason,
            url: $this->adminOrderUrl($sub->order),
            color: 'danger',
        );
        $this->alertRefundDue($sub->order);

        return $sub;
    }

    public function startPreparation(SubOrder $sub, ?User $actor = null): SubOrder
    {
        return $this->transition($sub, [SubOrderStatus::Acceptee], 'lancer la préparation de', $actor, 'a lancé la préparation', fn () => $sub->update(['status' => SubOrderStatus::EnPreparation]));
    }

    /** Commande prête à être récupérée par le livreur. */
    public function markReady(SubOrder $sub, ?User $actor = null): SubOrder
    {
        return $this->transition($sub, [SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation], 'marquer comme prête', $actor, 'a terminé la préparation (prête)', fn () => $sub->update([
            'status' => SubOrderStatus::Prete,
            'ready_at' => now(),
        ]));
    }

    /* ===================== Actions de FaiChap ===================== */

    /** Annulation par FaiChap (motif obligatoire). Le remboursement éventuel est enregistré à part. */
    public function cancel(Order $order, string $reason, ?User $actor = null): Order
    {
        if (trim($reason) === '') {
            throw new WorkflowException('Le motif d’annulation est obligatoire.');
        }

        $this->locked($order, function () use ($order, $reason, $actor) {
            $this->guardOrderActive($order);

            if ($order->delivery?->status === DeliveryStatus::EnLivraison) {
                throw new WorkflowException('La commande est déjà en route : signalez plutôt un incident sur la course.');
            }

            $order->update([
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $actor?->id,
            ]);

            $order->delivery?->update([
                'status' => DeliveryStatus::Annulee,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            // Les restaurants déjà refusés ont rendu leur stock flash au moment du refus.
            $this->releaseFlashStock($order->items()->whereHas('subOrder', fn ($q) => $q->where('status', '!=', SubOrderStatus::Refusee))->get());

            $this->resolver->refresh($order);
        });

        $this->log($order, $actor, 'Annulation : '.$reason);
        $this->alertRefundDue($order);

        return $order->refresh();
    }

    /**
     * Ajustement manuel des frais de livraison, avant la validation définitive (section 4.1) :
     * possible tant que la course n'est pas partie.
     */
    public function adjustDeliveryFee(Order $order, int $adjustment, string $reason, ?User $actor = null): Order
    {
        $this->locked($order, function () use ($order, $adjustment) {
            $this->guardOrderActive($order);

            if (in_array($order->delivery?->status, [DeliveryStatus::EnLivraison, DeliveryStatus::Livree], true)) {
                throw new WorkflowException('Les frais ne peuvent plus être ajustés : la course est partie.');
            }

            if ($order->delivery_fee + $adjustment < 0) {
                throw new WorkflowException('Les frais de livraison ne peuvent pas devenir négatifs.');
            }

            $order->delivery_fee_adjustment = $adjustment;
            $order->recomputeTotal();
            $order->save();
            $this->syncAmountToCollect($order);
        });

        $this->log($order, $actor, sprintf('Frais de livraison ajustés de %+d FCFA : %s', $adjustment, $reason));

        return $order->refresh();
    }

    /** Enregistre un remboursement réel (après annulation ou refus d'un restaurant). */
    public function recordRefund(Order $order, int $amount, string $reason, ?string $reference, ?User $actor = null): Refund
    {
        return $this->locked($order, function () use ($order, $amount, $reason, $reference, $actor) {
            $payment = $order->payments()->where('status', PaymentStatus::Reussi)->latest('confirmed_at')->first();

            if ($payment === null) {
                throw new WorkflowException('Aucun paiement réussi à rembourser pour cette commande.');
            }

            $alreadyRefunded = (int) $payment->refunds()->sum('amount');

            if ($amount < 1 || $amount > $payment->amount - $alreadyRefunded) {
                throw new WorkflowException(sprintf('Montant invalide : %d FCFA au maximum peuvent encore être remboursés.', $payment->amount - $alreadyRefunded));
            }

            $refund = $payment->refunds()->create([
                'amount' => $amount,
                'reason' => $reason,
                'reference' => $reference,
                'refunded_by' => $actor?->id,
                'refunded_at' => now(),
            ]);

            // Remboursement total : le paiement passe à « remboursé ».
            if ($alreadyRefunded + $amount >= $payment->amount) {
                $payment->update(['status' => PaymentStatus::Rembourse]);
                $order->update(['payment_status' => PaymentStatus::Rembourse]);
            }

            $this->log($order, $actor, sprintf('Remboursement de %d FCFA : %s', $amount, $reason));

            return $refund;
        });
    }

    /**
     * FaiChap a vérifié la transaction Mobile Money sur son relevé : le paiement est réussi.
     * C'est la seule façon de rendre « payée » une commande en validation manuelle.
     */
    public function confirmPayment(Order $order, ?User $actor = null): Order
    {
        $payment = $this->locked($order, function () use ($order) {
            $payment = $this->pendingPayment($order);
            $payment->update(['status' => PaymentStatus::Reussi, 'confirmed_at' => now()]);
            $order->update(['payment_status' => PaymentStatus::Reussi]);
            $order->delivery?->update(['amount_to_collect' => 0]);

            return $payment;
        });

        PaymentConfirmed::dispatch($order);
        $this->log($order, $actor, sprintf('Paiement validé (%s, réf. %s)', $payment->method->getLabel(), $payment->provider_reference ?? '—'));

        return $order->refresh();
    }

    /** Transaction introuvable sur le relevé : le paiement échoue, le client devra payer à nouveau ou à la livraison. */
    public function rejectPayment(Order $order, string $reason, ?User $actor = null): Order
    {
        $this->locked($order, function () use ($order) {
            $this->pendingPayment($order)->update(['status' => PaymentStatus::Echoue]);
            $order->update(['payment_status' => PaymentStatus::Echoue]);
            $this->syncAmountToCollect($order);
        });

        PaymentRejected::dispatch($order, $reason);
        $this->log($order, $actor, 'Paiement rejeté : '.$reason);

        return $order->refresh();
    }

    private function pendingPayment(Order $order): Payment
    {
        $payment = $order->payments()->whereIn('status', [PaymentStatus::EnAttente, PaymentStatus::EnVerification])->latest()->first();

        if ($payment === null) {
            throw new WorkflowException('Aucun paiement en attente de validation pour cette commande.');
        }

        return $payment;
    }

    /* ===================== Montants ===================== */

    /**
     * Recalcule les montants à partir des restaurants restants (après un refus) :
     * produits, frais de livraison (nombre de retraits), total. Les prix unitaires restent figés.
     */
    public function recalculate(Order $order): Order
    {
        $remaining = $order->subOrders()->where('status', '!=', SubOrderStatus::Refusee)->get();

        $order->products_total = (int) $remaining->sum('subtotal_public');
        $order->delivery_fee = $remaining->isEmpty() ? 0 : $this->fees->calculate($remaining->count(), $order->zone);
        $order->recomputeTotal();
        $order->save();

        $this->syncAmountToCollect($order);

        return $order;
    }

    /* ===================== Outils internes ===================== */

    /** Une seule opération à la fois par commande : les autres attendent, puis relisent son état à jour. */
    private function locked(Order $order, callable $work): mixed
    {
        return DB::transaction(function () use ($order, $work) {
            Order::whereKey($order->id)->lockForUpdate()->first();
            $order->refresh();

            return $work();
        });
    }

    /** Rend à la vente flash les quantités d'articles qui ne seront pas vendus. */
    private function releaseFlashStock(Collection $items): void
    {
        foreach ($items->whereNotNull('flash_sale_id') as $item) {
            FlashSale::whereKey($item->flash_sale_id)->where('sold', '>=', $item->quantity)->decrement('sold', $item->quantity);
        }
    }

    /** @param  list<SubOrderStatus>  $from  états de départ acceptés */
    private function transition(SubOrder $sub, array $from, string $verb, ?User $actor, string $what, callable $change): SubOrder
    {
        $this->locked($sub->order, function () use ($sub, $from, $verb, $change) {
            $sub->refresh();
            $this->guardOrderActive($sub->order);
            $this->guardSubStatus($sub, $from, $verb);
            $change();
            $this->resolver->refresh($sub->order);
        });

        $this->log($sub->order, $actor, "{$sub->partner->name} {$what}");

        return $sub->refresh();
    }

    /** Montant que le livreur encaisse : total si paiement à la livraison. */
    private function syncAmountToCollect(Order $order): void
    {
        $order->delivery?->update([
            'amount_to_collect' => $order->payment_status === PaymentStatus::Reussi ? 0 : $order->total,
        ]);
    }

    private function guardOrderActive(Order $order): void
    {
        if (in_array($order->status, [OrderStatus::Annulee, OrderStatus::Terminee], true)) {
            throw new WorkflowException("La commande {$order->reference} est {$order->status->getLabel()} : action impossible.");
        }
    }

    /** @param  list<SubOrderStatus>  $allowed */
    private function guardSubStatus(SubOrder $sub, array $allowed, string $verb): void
    {
        if (! in_array($sub->status, $allowed, true)) {
            throw new WorkflowException("Impossible de {$verb} cette commande : elle est « {$sub->status->getLabel()} ».");
        }
    }

    private function log(Order $order, ?User $actor, string $description): void
    {
        activity('commandes')->performedOn($order)->causedBy($actor)->log($description);
    }

    /** Le remboursement est fait par la comptabilité, pas par celui qui annule ou refuse : il faut donc la prévenir. */
    private function alertRefundDue(Order $order): void
    {
        $due = $order->fresh()->refundDue();

        if ($due > 0) {
            StaffAlert::send(
                "Remboursement à faire : {$order->reference}",
                sprintf('%s FCFA à rendre à %s.', number_format($due, 0, ',', ' '), $order->customer_name),
                'finance',
                $this->adminOrderUrl($order),
            );
        }
    }

    private function adminOrderUrl(Order $order): string
    {
        return url('/admin/orders/'.$order->id);
    }
}
