<?php

namespace App\Services;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;

/**
 * Calcule le statut global d'une commande à partir de ses sous-commandes et de sa course
 * (section 3.1). Le statut global n'est jamais saisi à la main.
 */
class OrderStatusResolver
{
    public function resolve(Order $order): OrderStatus
    {
        if ($order->cancelled_at !== null) {
            return OrderStatus::Annulee;
        }

        $delivery = $order->delivery;

        if ($delivery?->status === DeliveryStatus::Livree) {
            return OrderStatus::Terminee;
        }

        if ($delivery?->status === DeliveryStatus::EnLivraison) {
            return OrderStatus::EnLivraison;
        }

        $subs = $order->subOrders->reject(fn ($s) => $s->status === SubOrderStatus::Refusee);

        if ($order->subOrders->isEmpty()) {
            return OrderStatus::Recue;
        }

        // Tous les restaurants ont refusé : la commande est annulée.
        if ($subs->isEmpty()) {
            return OrderStatus::Annulee;
        }

        if ($subs->every(fn ($s) => $s->status === SubOrderStatus::Recuperee)) {
            return OrderStatus::ProduitsRecuperes;
        }

        if ($subs->contains(fn ($s) => $s->status === SubOrderStatus::EnAttente)) {
            return OrderStatus::EnAttente;
        }

        $courierAssigned = $delivery?->courier_id !== null
            && $delivery->courier_acceptance !== CourierAcceptance::Refusee;

        if ($courierAssigned) {
            return OrderStatus::LivreurAffecte;
        }

        if ($subs->contains(fn ($s) => in_array($s->status, [SubOrderStatus::EnPreparation, SubOrderStatus::Prete, SubOrderStatus::Recuperee], true))) {
            return OrderStatus::EnPreparation;
        }

        return OrderStatus::Confirmee;
    }

    /** Met à jour et enregistre le statut ; renvoie true s'il a changé. */
    public function refresh(Order $order): bool
    {
        // Toujours relire sous-commandes et course : elles viennent souvent d'être modifiées.
        $order->load(['subOrders', 'delivery']);
        $from = $order->status;
        $status = $this->resolve($order);

        if ($from === $status) {
            return false;
        }

        $order->status = $status;

        if ($status === OrderStatus::Annulee && $order->cancelled_at === null) {
            $order->cancelled_at = now();
            $order->cancel_reason ??= 'Tous les restaurants ont refusé la commande';
        }

        // Première confirmation : tous les restaurants restants ont accepté.
        if ($order->confirmed_at === null && ! in_array($status, [OrderStatus::Recue, OrderStatus::EnAttente, OrderStatus::Annulee], true)) {
            $order->confirmed_at = now();
        }

        $order->save();

        OrderStatusChanged::dispatch($order, $from, $status);

        return true;
    }
}
