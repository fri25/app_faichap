<?php

namespace App\Livewire\Client;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\Payment;
use App\Models\TrackingLink;
use App\Payments\ManualMobileMoneyGateway;
use App\Payments\PaymentManager;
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
        return TrackingLink::with(['order.subOrders.partner', 'order.subOrders.items', 'order.delivery.courier.user', 'order.payments', 'delivery.stops'])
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

        return view('livewire.client.tracking-page', [
            'order' => $order,
            'delivery' => $link->delivery ?? $order?->delivery,
            'steps' => $steps,
            'current' => $order ? $steps->search($order->status) : null,
            'payment' => $payment,
            'instructions' => $order?->payment_method ? app(PaymentManager::class)->for($order->payment_method)->instructions($order, $payment) : null,
            'eta' => $order ? $this->eta($order) : null,
        ]);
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
