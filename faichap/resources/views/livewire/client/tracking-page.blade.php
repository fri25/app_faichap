@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA')
<div class="mx-auto max-w-5xl px-4 pt-6" wire:poll.15s>
    @if ($order)
        <div class="grid gap-4 md:grid-cols-[1fr_340px]">
            <div class="space-y-4">
                <div class="card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold tracking-wide text-gris">COMMANDE</p>
                            <h1 class="text-2xl font-extrabold">{{ $order->reference }}</h1>
                        </div>
                        <span @class(['badge text-sm', 'bg-vert-clair text-vert' => $order->status->value === 'terminee', 'bg-rouge-clair text-rouge' => $order->status->value === 'annulee', 'bg-jaune-clair text-encre' => ! in_array($order->status->value, ['terminee', 'annulee'])])>
                            {{ $order->status->getLabel() }}
                        </span>
                    </div>

                    @if ($order->status->value === 'annulee')
                        <p class="mt-3 rounded-xl bg-rouge-clair p-3 text-sm text-rouge">Commande annulée{{ $order->cancel_reason ? ' : '.$order->cancel_reason : '' }}.</p>
                    @else
                        @if ($eta)
                            <div class="mt-3 flex justify-between text-sm"><span class="text-gris">Arrivée estimée</span><b>≈ {{ $eta }} min</b></div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-fond">
                                <div class="h-full rounded-full bg-gradient-to-r from-bleu to-jaune transition-all" style="width: {{ $current === false || $current === null ? 5 : round(($current + 1) / $steps->count() * 100) }}%"></div>
                            </div>
                        @endif
                        <ol class="mt-4 space-y-1">
                            @foreach ($steps as $i => $step)
                                @php($state = $current === false ? 'todo' : ($i < $current ? 'done' : ($i === $current ? 'cur' : 'todo')))
                                <li class="flex items-center gap-3 py-1.5">
                                    <span @class(['grid size-7 shrink-0 place-items-center rounded-full border-2 text-xs font-bold', 'border-vert bg-vert text-white' => $state === 'done', 'border-bleu bg-bleu text-white' => $state === 'cur', 'border-ligne text-gris' => $state === 'todo'])>
                                        @if ($state === 'done') ✓ @else {{ $i + 1 }} @endif
                                    </span>
                                    <span @class(['text-sm', 'font-extrabold text-bleu' => $state === 'cur', 'text-gris' => $state === 'todo'])>{{ $step->getLabel() }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>

                <div class="card">
                    <h2 class="mb-2 font-extrabold">Détail</h2>
                    @foreach ($order->subOrders as $sub)
                        <div class="mb-3">
                            <div class="flex items-center justify-between">
                                <b class="text-sm">{{ $sub->partner->name }}</b>
                                <span class="badge bg-fond text-gris">{{ $sub->status->getLabel() }}</span>
                            </div>
                            @foreach ($sub->items as $item)
                                <div @class(['flex justify-between text-sm', 'text-gris line-through' => $sub->status->value === 'refusee'])>
                                    <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                                    <span>{{ $fcfa($item->public_price * $item->quantity) }}</span>
                                </div>
                            @endforeach
                            @if ($sub->refusal_reason)
                                <p class="text-xs text-rouge">Refusé : {{ $sub->refusal_reason }} — ces produits ne vous sont pas facturés.</p>
                            @endif
                        </div>
                    @endforeach
                    <div class="flex justify-between border-t border-ligne pt-2 text-sm"><span>Livraison</span><span>{{ $fcfa($order->delivery_charge) }}</span></div>
                    <div class="flex justify-between text-base font-extrabold"><span>Total</span><span>{{ $fcfa($order->total) }}</span></div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card">
                    <h2 class="mb-2 font-extrabold">Paiement</h2>
                    <div class="flex items-center justify-between text-sm">
                        <span>{{ $order->payment_method?->getLabel() }}</span>
                        <span @class(['badge', 'bg-vert-clair text-vert' => $order->payment_status->value === 'reussi', 'bg-rouge-clair text-rouge' => $order->payment_status->value === 'echoue', 'bg-jaune-clair text-encre' => ! in_array($order->payment_status->value, ['reussi', 'echoue'])])>{{ $order->payment_status->getLabel() }}</span>
                    </div>
                    @if ($instructions && ! in_array($order->payment_status->value, ['reussi', 'rembourse']) && $order->status->value !== 'annulee')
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
                                    <button class="btn-primary">Envoyer</button>
                                </div>
                                @error('paymentReference') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                            </form>
                        @elseif ($order->payment_status->value === 'en_verification')
                            <p class="mt-2 text-xs text-gris">Référence reçue ({{ $payment?->provider_reference }}). FaiChap vérifie votre paiement.</p>
                        @endif
                    @endif
                    <p class="mt-3 text-xs text-gris">Le paiement passe à « Réussi » uniquement après confirmation réelle.</p>
                </div>

                @if ($order->delivery?->courier)
                    <div class="card">
                        <h2 class="mb-1 font-extrabold">Votre livreur</h2>
                        <p class="text-sm">{{ $order->delivery->courier->name }}</p>
                    </div>
                @endif

                <div class="card">
                    <h2 class="mb-2 font-extrabold">Un problème ?</h2>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ \App\Support\ClientContext::whatsappUrl('Bonjour FaiChap, à propos de la commande '.$order->reference) }}" target="_blank" rel="noopener" class="btn-vert"><x-client.icon name="msg" class="size-4" />WhatsApp</a>
                        <a href="tel:{{ preg_replace('/\s/', '', config('faichap.contact.phone')) }}" class="btn-ghost"><x-client.icon name="phone" class="size-4" />Appeler</a>
                    </div>
                    <p class="mt-3 text-xs text-gris">Gardez ce lien pour suivre votre commande, même sans compte.</p>
                </div>
            </div>
        </div>
    @elseif ($delivery)
        <div class="card mx-auto max-w-lg">
            <p class="text-xs font-bold tracking-wide text-gris">COURSE</p>
            <h1 class="text-2xl font-extrabold">{{ $delivery->reference }}</h1>
            <p class="mt-2"><span class="badge bg-jaune-clair text-encre">{{ $delivery->status->getLabel() }}</span></p>
            <ol class="mt-4 space-y-1">
                @foreach ($delivery->stops as $stop)
                    <li class="flex items-center gap-3 py-1.5">
                        <span @class(['grid size-7 place-items-center rounded-full border-2 text-xs font-bold', 'border-vert bg-vert text-white' => $stop->status->value === 'faite', 'border-ligne text-gris' => $stop->status->value !== 'faite'])>{{ $stop->status->value === 'faite' ? '✓' : $stop->sequence }}</span>
                        <span class="text-sm">{{ $stop->type->getLabel() }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</div>
