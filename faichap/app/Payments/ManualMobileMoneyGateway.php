<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\Order;
use App\Models\Payment;
use App\Support\StaffAlert;

/**
 * Mobile Money vers un numéro marchand FaiChap, validé manuellement (option de la section 6).
 * 1. le client envoie le montant au numéro marchand ;
 * 2. il saisit la référence de la transaction → paiement « en vérification » ;
 * 3. FaiChap vérifie sur son relevé et valide → « réussi ».
 */
class ManualMobileMoneyGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual_momo';
    }

    public function initiate(Order $order): ?Payment
    {
        return $order->payments()->firstOrCreate(
            ['idempotency_key' => "order-{$order->reference}-{$order->payment_method->value}"],
            [
                'gateway' => $this->key(),
                'method' => $order->payment_method,
                'amount' => $order->total,
                'status' => PaymentStatus::EnAttente,
            ],
        );
    }

    public function instructions(Order $order, ?Payment $payment): ?array
    {
        $number = config('faichap.payments.merchant_numbers.'.$order->payment_method->value);

        return [
            'title' => 'Payer par '.$order->payment_method->getLabel(),
            'lines' => [
                sprintf('Envoyez %s FCFA au numéro marchand %s.', number_format($payment?->amount ?? $order->total, 0, ',', ' '), $number),
                "Indiquez le motif : {$order->reference}.",
                'Saisissez ensuite la référence de la transaction reçue par SMS.',
            ],
            'needs_reference' => $payment?->status === PaymentStatus::EnAttente,
        ];
    }

    /** Le client déclare sa transaction : FaiChap doit la vérifier. */
    public function submitReference(Payment $payment, string $reference): Payment
    {
        $reference = strtoupper(trim($reference));

        if ($payment->status !== PaymentStatus::EnAttente) {
            throw new WorkflowException('Ce paiement n’attend plus de référence.');
        }

        if (! preg_match('/^[A-Z0-9.\-]{4,40}$/', $reference)) {
            throw new WorkflowException('Référence de transaction invalide.');
        }

        // Une même référence ne peut pas payer deux commandes (idempotence).
        if (Payment::where('gateway', $this->key())->where('provider_reference', $reference)->whereKeyNot($payment->id)->exists()) {
            throw new WorkflowException('Cette référence de transaction a déjà été utilisée.');
        }

        $payment->update(['provider_reference' => $reference, 'status' => PaymentStatus::EnVerification]);
        $payment->order?->update(['payment_status' => PaymentStatus::EnVerification]);

        StaffAlert::send(
            "Paiement à vérifier : {$payment->order?->reference}",
            sprintf('%s FCFA par %s — réf. %s', number_format($payment->amount, 0, ',', ' '), $payment->method->getLabel(), $reference),
            'finance',
            url('/admin/orders/'.$payment->order_id),
            'info',
        );

        return $payment;
    }

    public static function supports(PaymentMethod $method): bool
    {
        return in_array($method, [PaymentMethod::MtnMomo, PaymentMethod::MoovMoney], true);
    }
}
