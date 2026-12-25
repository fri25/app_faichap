<?php

namespace App\Livewire\Client;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TrackingLink;
use App\Payments\ManualMobileMoneyGateway;
use App\Payments\PaymentManager;
use App\Support\Sky;
use App\Support\TrackingScene;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Suivi sans inscription (section 4.4) : étapes, avancement, paiement.
 * Aucune donnée personnelle sensible n'est affichée (ni adresse ni téléphone du client).
 */
#[Layout('layouts.client')]
#[Title('Suivi de commande')]
class TrackingPage extends Component
{
    #[Locked]
    public string $token;

    public string $paymentReference = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $link = $this->link();
        $link->forceFill(['last_viewed_at' => now()])->saveQuietly();
    }

    private function link(): TrackingLink
    {
        return TrackingLink::with(['order.subOrders.partner', 'order.subOrders.items.product.media', 'order.subOrders.items.product.cuisineCategory', 'order.delivery.courier.user', 'order.payments', 'delivery.stops', 'delivery.courier.user'])
            ->where('token', $this->token)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->firstOrFail();
    }

    /** Le client déclare la référence de sa transaction Mobile Money. */
    public function submitPaymentReference(): void
    {
        $this->validate(['paymentReference' => ['required', 'string', 'max:40']], [], ['paymentReference' => 'référence']);

        $key = 'payment-ref:'.$this->token;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('paymentReference', 'Trop d’essais. Contactez FaiChap.');

            return;
        }
        RateLimiter::hit($key, 3600);

        $order = $this->link()->order;
        $payment = $order?->payments->firstWhere('status', PaymentStatus::EnAttente);
        $gateway = $order ? app(PaymentManager::class)->for($order->payment_method) : null;

        if (! $payment instanceof Payment || ! $gateway instanceof ManualMobileMoneyGateway) {
            $this->addError('paymentReference', 'Aucun paiement n’attend de référence.');

            return;
        }

        try {
            $gateway->submitReference($payment, $this->paymentReference);
            $this->reset('paymentReference');
            $this->dispatch('toast', text: 'Référence envoyée : FaiChap vérifie votre paiement.');
        } catch (WorkflowException $e) {
            $this->addError('paymentReference', $e->getMessage());
        }
    }

    public function render()
    {
        $link = $this->link();
        $order = $link->order;
        $steps = collect(OrderStatus::cases())->reject(fn ($s) => in_array($s, [OrderStatus::Annulee, OrderStatus::Recue], true))->values();
        $payment = $order?->payments->sortByDesc('id')->first();

        $delivery = $link->delivery ?? $order?->delivery;
        $paymentOpen = $order && ! in_array($order->payment_status, [PaymentStatus::Reussi, PaymentStatus::Rembourse], true) && $order->status !== OrderStatus::Annulee;

        return view('livewire.client.tracking-page', [
            'order' => $order,
            'delivery' => $delivery,
            'scene' => $order ? TrackingScene::forOrder($order) : ($delivery ? TrackingScene::forDelivery($delivery) : null),
            'moment' => Sky::moment(),
            'times' => $order ? $this->times($order) : [],
            'paymentOpen' => $paymentOpen,
            'steps' => $steps,
            'current' => $order ? $steps->search($order->status) : null,
            'payment' => $payment,
            'instructions' => $order?->payment_method ? app(PaymentManager::class)->for($order->payment_method)->instructions($order, $payment) : null,
            'eta' => $order ? $this->eta($order) : null,
        ]);
    }

    /** Heure réelle des étapes connues. @return array<string, ?Carbon> */
    private function times(Order $order): array
    {
        return [
            OrderStatus::EnAttente->value => $order->created_at,
            OrderStatus::Confirmee->value => $order->confirmed_at,
            OrderStatus::LivreurAffecte->value => $order->delivery?->assigned_at,
            OrderStatus::ProduitsRecuperes->value => $order->subOrders->max('picked_up_at'),
            OrderStatus::EnLivraison->value => $order->delivery?->departed_at,
            OrderStatus::Terminee->value => $order->delivered_at,
        ];
    }

    /** Estimation grossière : préparation la plus longue + 15 min de trajet. */
    private function eta($order): ?int
    {
        if (in_array($order->status, [OrderStatus::Terminee, OrderStatus::Annulee], true)) {
            return null;
        }
        $prep = (int) $order->subOrders->max(fn ($s) => $s->prep_minutes ?? $s->partner->default_prep_minutes);
        $remaining = $order->created_at->copy()->addMinutes($prep + 15)->diffInMinutes(now(), false);

        return max(5, (int) -$remaining);
    }
}
