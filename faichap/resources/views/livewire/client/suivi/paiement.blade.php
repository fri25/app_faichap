<div class="card">
    <h2 class="titre-carte">Paiement</h2>
    <div class="flex items-center justify-between text-sm">
        <span>{{ $order->payment_method?->getLabel() }}</span>
        <span @class(['badge', 'bg-vert-clair text-vert' => $order->payment_status->value === 'reussi', 'bg-rouge-clair text-rouge' => $order->payment_status->value === 'echoue', 'bg-jaune-clair text-encre' => ! in_array($order->payment_status->value, ['reussi', 'echoue'])])>{{ $order->payment_status->getLabel() }}</span>
    </div>
    @if ($instructions && $paymentOpen)
        <div class="mt-3 rounded-xl bg-bleu-clair p-3 text-sm text-bleu-fonce">
            <p class="font-extrabold">{{ $instructions['title'] }}</p>
            @foreach ($instructions['lines'] as $line)
                <p class="mt-1">{{ $line }}</p>
            @endforeach
        </div>
        @if ($instructions['needs_reference'])
            <form wire:submit="submitPaymentReference" class="mt-3">
                <label class="label" for="ref">Référence de la transaction</label>
                <div class="flex gap-2">
                    <input id="ref" wire:model="paymentReference" class="input uppercase" placeholder="Ex. : MP241217.1530.A12345">
                    <button class="btn-primary shrink-0">Envoyer</button>
                </div>
                @error('paymentReference') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
            </form>
        @elseif ($order->payment_status->value === 'en_verification')
            <p class="mt-2 text-xs text-gris">Référence reçue ({{ $payment?->provider_reference }}). FaiChap vérifie votre paiement.</p>
        @endif
    @endif
    <p class="mt-3 text-xs text-gris">Le paiement passe à « Réussi » uniquement après confirmation réelle.</p>
</div>
