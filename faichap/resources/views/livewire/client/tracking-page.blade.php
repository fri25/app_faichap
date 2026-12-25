@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA')
<div wire:poll.15s>
    @if ($scene)
        @include('livewire.client.suivi.scene')
    @endif

    <div @class(['relative mx-auto max-w-5xl px-4', '-mt-5' => $scene, 'pt-6' => ! $scene])>
        @if ($order)
            {{-- Un paiement attend une action du client : il passe en premier. --}}
            @if ($paymentOpen && ($instructions['needs_reference'] ?? false))
                <div class="mb-4">@include('livewire.client.suivi.paiement')</div>
            @endif

            <div class="grid gap-4 md:grid-cols-[1fr_340px]">
                <div class="space-y-5">
                    <div class="card">
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                            @if ($scene)
                                <h2 class="titre-carte">Feuille de route</h2>
                            @else
                                <h1 class="text-2xl font-extrabold italic">Commande {{ $order->reference }}</h1>
                            @endif
                            <span @class(['badge shrink-0 text-sm', 'bg-vert-clair text-vert' => $order->status->value === 'terminee', 'bg-rouge-clair text-rouge' => $order->status->value === 'annulee', 'bg-jaune-clair text-encre' => ! in_array($order->status->value, ['terminee', 'annulee'])])>
                                {{ $order->status->getLabel() }}
                            </span>
                        </div>

                        @if ($order->status->value === 'annulee')
                            <p class="mt-3 rounded-xl bg-rouge-clair p-3 text-sm text-rouge">Commande annulée{{ $order->cancel_reason ? ' : '.$order->cancel_reason : '' }}.</p>
                        @else
                            <ol class="etapes mt-3">
                                @foreach ($steps as $i => $step)
                                    @php($state = $current === false ? 'todo' : ($i < $current || $order->status->value === 'terminee' ? 'done' : ($i === $current ? 'cur' : 'todo')))
                                    <li @class(['etape-faite' => $state === 'done', 'etape-actuelle' => $state === 'cur']) @if ($state === 'cur') aria-current="step" @endif>
                                        <span class="etape-point">@if ($state === 'done')<x-client.icon name="check" class="size-4" /><span class="sr-only">Fait :</span>@else{{ $i + 1 }}@endif</span>
                                        <span @class(['flex-1 text-sm', 'text-base font-extrabold' => $state === 'cur', 'text-gris' => $state === 'todo'])>{{ $step->getLabel() }}</span>
                                        @if ($state !== 'todo' && ($times[$step->value] ?? null))
                                            <time class="text-xs font-bold text-gris tabular-nums">{{ $times[$step->value]->format('H:i') }}</time>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>

                    <div class="ticket">
                        <h2 class="titre-carte">Votre ticket</h2>
                        @foreach ($order->subOrders as $sub)
                            <hr>
                            <div class="flex items-center justify-between gap-3">
                                <b class="text-sm text-bleu">{{ $sub->partner->name }}</b>
                                <span class="badge bg-fond text-gris">{{ $sub->status->getLabel() }}</span>
                            </div>
                            @foreach ($sub->items as $item)
                                <div @class(['mt-1 flex justify-between gap-3 text-sm', 'text-gris line-through' => $sub->status->value === 'refusee'])>
                                    <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                                    <span class="shrink-0 tabular-nums">{{ $fcfa($item->line_total) }}</span>
                                </div>
                            @endforeach
                            @if ($sub->refusal_reason)
                                <p class="mt-1 text-xs text-rouge">Refusé : {{ $sub->refusal_reason }} — ces produits ne vous sont pas facturés.</p>
                            @endif
                        @endforeach
                        <hr>
                        <div class="flex justify-between text-sm"><span>Livraison</span><span class="tabular-nums">{{ $fcfa($order->delivery_charge) }}</span></div>
                        <div class="mt-1 flex justify-between text-xl font-extrabold"><span>Total</span><span class="tabular-nums">{{ $fcfa($order->total) }}</span></div>
                    </div>
                </div>

                <div class="space-y-5">
                    @unless ($paymentOpen && ($instructions['needs_reference'] ?? false))
                        @include('livewire.client.suivi.paiement')
                    @endunless

                    @if ($order->delivery?->courier)
                        <div class="card flex items-center gap-3">
                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-jaune text-encre"><x-client.icon name="truck" class="size-6" /></span>
                            <div>
                                <h2 class="text-xs font-bold text-gris">Votre livreur</h2>
                                <p class="text-lg leading-tight font-extrabold">{{ $order->delivery->courier->name }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="card">
                        <h2 class="titre-carte">Un problème ?</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ \App\Support\ClientContext::whatsappUrl('Bonjour FaiChap, à propos de la commande '.$order->reference) }}" target="_blank" rel="noopener" class="btn-vert"><x-client.icon name="msg" class="size-4" />WhatsApp</a>
                            <a href="tel:{{ preg_replace('/\s/', '', config('faichap.contact.phone')) }}" class="btn-ghost"><x-client.icon name="phone" class="size-4" />Appeler</a>
                        </div>
                        <p class="mt-3 text-xs text-gris">Gardez ce lien pour suivre votre commande, même sans compte.</p>
                    </div>
                </div>
            </div>
        @elseif ($delivery)
            <div class="card mx-auto max-w-lg">
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                    @if ($scene)
                        <h2 class="titre-carte">Feuille de route</h2>
                    @else
                        <h1 class="text-2xl font-extrabold italic">Course {{ $delivery->reference }}</h1>
                    @endif
                    <span class="badge shrink-0 bg-jaune-clair text-encre">{{ $delivery->status->getLabel() }}</span>
                </div>
                <ol class="etapes mt-3">
                    @foreach ($delivery->stops as $stop)
                        @php($done = $stop->status->value === 'faite')
                        <li @class(['etape-faite' => $done])>
                            <span class="etape-point">@if ($done)<x-client.icon name="check" class="size-4" /><span class="sr-only">Fait :</span>@else{{ $stop->sequence }}@endif</span>
                            <span class="flex-1 text-sm font-bold">{{ $stop->type->getLabel() }}</span>
                            @if ($done && $stop->completed_at)<time class="text-xs font-bold text-gris tabular-nums">{{ $stop->completed_at->format('H:i') }}</time>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>
</div>