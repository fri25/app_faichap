<?php

namespace App\Listeners;

use App\Enums\NotificationChannel;
use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Events\CourierAssigned;
use App\Events\ManualDeliveryCreated;
use App\Events\OrderPlaced;
use App\Events\OrderStatusChanged;
use App\Events\PartnerResponseOverdue;
use App\Events\PaymentConfirmed;
use App\Events\PaymentRejected;
use App\Events\SubOrderRefused;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Clients\ClientMessage;
use App\Notifications\PartnerReminderSms;
use App\Notifications\TeamNotification;
use App\Support\StaffAlert;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Applique le tableau « Qui reçoit quoi » de la section 4.6 :
 * client → WhatsApp (SMS si préféré ou en repli) ; partenaire → site + push ; livreur → push + site ;
 * admin → site (alertes) et email pour les échecs de paiement.
 */
class NotificationDispatcher
{
    /* ======================= Commande ======================= */

    /** Nouvelle commande : chaque restaurant reçoit sa sous-commande (site + push + son). */
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('subOrders.items');

        foreach ($order->subOrders as $sub) {
            $this->notifyPartner($sub->partner_id, new TeamNotification(
                kind: 'nouvelle_commande',
                title: "Nouvelle commande {$order->reference}",
                body: sprintf('%d article(s) — %s F. Acceptez-la ou refusez-la.', $sub->items->sum('quantity'), number_format($sub->subtotal_partner, 0, ',', ' ')),
                url: url("/partenaire/sub-orders/{$sub->id}"),
                urgent: true,
                color: 'warning',
            ));
        }
    }

    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['subOrders', 'delivery.courier.user']);
        $from = $event->from;

        match ($event->to) {
            OrderStatus::Annulee => $this->orderCancelled($order),
            OrderStatus::Terminee => $this->orderDelivered($order),
            OrderStatus::EnLivraison => $this->client($order, 'en_route', [
                'collect' => $order->delivery?->amount_to_collect
                    ? sprintf('Préparez %s FCFA. ', number_format($order->delivery->amount_to_collect, 0, ',', ' '))
                    : 'Rien à payer au livreur. ',
            ]),
            default => null,
        };

        // Première confirmation (tous les restaurants restants ont accepté).
        $firstConfirmation = in_array($from, [OrderStatus::Recue, OrderStatus::EnAttente, null], true)
            && ! in_array($event->to, [OrderStatus::Recue, OrderStatus::EnAttente, OrderStatus::Annulee], true);

        if ($firstConfirmation) {
            $this->client($order, 'commande_confirmee');
        } elseif ($event->to === OrderStatus::LivreurAffecte && $order->delivery?->courier) {
            $this->client($order, 'livreur_affecte', ['courier' => $order->delivery->courier->name]);
        }
    }

    /** Refus d'un restaurant alors que la commande continue avec les autres. */
    public function handleSubOrderRefused(SubOrderRefused $event): void
    {
        $order = $event->subOrder->order->fresh();
        if ($order->status === OrderStatus::Annulee) {
            return; // le message d'annulation part via OrderStatusChanged
        }

        $this->client($order, 'refus_partiel', [
            'restaurant' => $event->subOrder->partner->name,
            'reason' => Str::before((string) $event->subOrder->refusal_reason, ' — '),
            'total' => number_format($order->total, 0, ',', ' '),
        ]);
    }

    public function handlePaymentConfirmed(PaymentConfirmed $event): void
    {
        $this->client($event->order, 'paiement_confirme', ['total' => number_format($event->order->total, 0, ',', ' ')]);
    }

    /** Échec de paiement : alerte site + email à l'équipe finance. */
    public function handlePaymentRejected(PaymentRejected $event): void
    {
        StaffAlert::send(
            "Paiement rejeté : {$event->order->reference}",
            $event->reason,
            'finance',
            url('/admin/orders/'.$event->order->id),
            'danger',
            email: true,
        );
    }

    /** Partenaire sans réponse : relance SMS au contact privé du restaurant. */
    public function handlePartnerResponseOverdue(PartnerResponseOverdue $event): void
    {
        $partner = $event->subOrder->partner;
        if (blank($partner->private_phone)) {
            return;
        }

        Notification::route('sms', $partner->private_phone)
            ->notify(new PartnerReminderSms($event->subOrder->order->reference, (int) Setting::get('partner_response_minutes', 10)));
    }

    /* ======================= Course ======================= */

    /** Nouvelle course proposée au livreur : push qui reste affiché + cloche. */
    public function handleCourierAssigned(CourierAssigned $event): void
    {
        $delivery = $event->delivery->loadMissing(['courier.user', 'stops']);
        $user = $delivery->courier?->user;
        if (! $user) {
            return;
        }

        $user->notify(new TeamNotification(
            kind: 'course_proposee',
            title: "Nouvelle course {$delivery->reference}",
            body: sprintf('%d retrait(s). Acceptez-la ou signalez votre indisponibilité.', $delivery->stops->where('type.value', 'retrait')->count()),
            url: url('/livreur'),
            urgent: true,
            color: 'warning',
        ));
    }

    /** Course manuelle : le client reçoit son lien de suivi (WhatsApp, sinon SMS). */
    public function handleManualDeliveryCreated(ManualDeliveryCreated $event): void
    {
        $this->client($event->delivery, 'lien_suivi_course');
    }

    /* ======================= Outils ======================= */

    private function orderCancelled(Order $order): void
    {
        $this->client($order, 'annulee', ['reason' => $order->cancel_reason ?? 'raison non précisée']);

        foreach ($order->subOrders->where('status', '!=', SubOrderStatus::Refusee) as $sub) {
            $this->notifyPartner($sub->partner_id, new TeamNotification(
                kind: 'annulation',
                title: "Commande {$order->reference} annulée",
                body: 'Ne la préparez pas. Motif : '.($order->cancel_reason ?? '—'),
                url: url("/partenaire/sub-orders/{$sub->id}"),
                color: 'danger',
            ));
        }

        $order->delivery?->courier?->user?->notify(new TeamNotification(
            kind: 'annulation',
            title: "Course {$order->delivery->reference} annulée",
            body: 'La commande a été annulée : ne vous déplacez pas.',
            url: url('/livreur'),
            color: 'danger',
        ));
    }

    private function orderDelivered(Order $order): void
    {
        $this->client($order, 'livree');

        foreach ($order->subOrders->where('status', '!=', SubOrderStatus::Refusee) as $sub) {
            $this->notifyPartner($sub->partner_id, new TeamNotification(
                kind: 'livree',
                title: "Commande {$order->reference} livrée",
                body: 'Le client a bien reçu sa commande.',
                push: false,
                color: 'success',
            ));
        }
    }

    private function notifyPartner(int $partnerId, TeamNotification $notification): void
    {
        $users = User::where('partner_id', $partnerId)->where('is_active', true)->get();
        Notification::send($users, $notification);
    }

    /**
     * Message au client d'une commande ou d'une course. Le client sans compte reçoit WhatsApp ;
     * un client connecté peut avoir choisi le SMS, ou désactivé les deux (il suit alors sur le site).
     */
    private function client(Order|Delivery $subject, string $event, array $vars = []): void
    {
        $phone = $subject->customer_phone;
        if (blank($phone)) {
            return;
        }

        $preferSms = false;
        $user = $subject instanceof Order ? $subject->user : null;
        if ($user) {
            $disabled = $user->notificationPreferences()->where('enabled', false)->pluck('channel')->map->value->all();
            $whatsappOff = in_array(NotificationChannel::Whatsapp->value, $disabled, true);
            $smsOff = in_array(NotificationChannel::Sms->value, $disabled, true);
            if ($whatsappOff && $smsOff && $event !== 'lien_suivi_course') {
                return;
            }
            $preferSms = $whatsappOff;
        }

        $link = $subject->trackingLink;

        Notification::route('whatsapp', $phone)->route('sms', $phone)->notify(new ClientMessage($event, array_merge([
            'name' => Str::before(trim($subject->customer_name), ' '),
            'ref' => $subject->reference,
            'url' => $link ? $link->url : url('/'),
        ], $vars), $preferSms));
    }
}
