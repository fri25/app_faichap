@php
    $fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA';
@endphp
<div wire:poll.15s
     x-data="{ push: window.FaiChap?.pushState() ?? 'unsupported', sound: false, error: '' }"
     x-init="$wire.$watch('proposedCount', (now, before) => { if (now > before) window.FaiChap?.beep() })">
    {{-- Activation des notifications et du son (une fois par appareil) --}}
    <div x-show="push !== 'granted' || ! sound" x-cloak class="mb-4 rounded-2xl bg-encre p-4 text-white">
        <p class="font-extrabold">Ne manquez aucune course</p>
        <p class="text-sm text-white/70">Activez les notifications et le son sur ce téléphone.</p>
        <button class="btn-jaune mt-3 w-full" @click="window.FaiChap.unlockSound(); sound = true; window.FaiChap.enablePush().then(() => push = 'granted').catch(e => error = e.message)">Activer</button>
        <p x-show="error" x-text="error" class="mt-2 text-xs text-jaune"></p>
    </div>

    <div class="mb-3 flex items-center justify-between">
        <h1 class="text-xl font-extrabold">Mes courses</h1>
        <span class="text-sm text-gris">{{ $deliveries->count() }} en cours</span>
    </div>

    @forelse ($deliveries as $d)
        @php
            $mine = $d->courier_id === $courierId;
            $order = $d->order;
            $pickups = $d->stops->where('type.value', 'retrait');
            $allPicked = $pickups->every(fn ($s) => $s->status->value === 'faite');
            $dropoff = $d->stops->firstWhere('type.value', 'livraison');
            $destination = $order ? collect([$order->zone_name, $order->landmark, $order->address_details])->filter()->join(' — ') : $d->destination;
        @endphp
        <article class="card mb-4" wire:key="d-{{ $d->id }}">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="font-extrabold">{{ $d->reference }}</p>
                    <p class="text-xs text-gris">{{ $order ? 'Commande '.$order->reference : $d->service_type->getLabel() }}</p>
                </div>
                <span class="badge bg-jaune-clair text-encre">{{ $d->status->getLabel() }}</span>
            </div>

            @if ($mine && $d->courier_acceptance?->value === 'proposee')
                <div class="mt-3 rounded-xl bg-bleu-clair p-3">
                    <p class="text-sm font-extrabold text-bleu-fonce">Nouvelle course</p>
                    <p class="text-xs text-bleu-fonce">Acceptez-la ou signalez que vous êtes indisponible.</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button wire:click="accept({{ $d->id }})" class="btn-vert py-3">Accepter</button>
                        <button wire:click="decline({{ $d->id }})" wire:confirm="Signaler que vous êtes indisponible pour cette course ?" class="btn border border-rouge bg-white py-3 text-rouge">Indisponible</button>
                    </div>
                </div>
            @elseif (! $mine)
                <p class="mt-2 rounded-xl bg-jaune-clair p-2 text-xs font-bold">Une étape de cette course vous a été confiée.</p>
            @endif

            <h2 class="mt-4 mb-1 text-sm font-extrabold">Points de retrait</h2>
            @foreach ($pickups as $i => $stop)
                @php
                    $forMe = $stop->courier_id === $courierId || ($stop->courier_id === null && $mine);
                @endphp
                <div class="flex items-center gap-2 border-t border-ligne py-2.5" wire:key="s-{{ $stop->id }}">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold">{{ $loop->iteration }}. {{ $stop->partner?->name ?? $stop->address }}</p>
                        <p class="text-xs text-gris">
                            @if ($stop->status->value === 'faite')
                                Récupéré à {{ $stop->completed_at?->format('H:i') }}
                            @elseif ($stop->subOrder)
                                Restaurant : {{ $stop->subOrder->status->getLabel() }}{{ $stop->subOrder->prep_minutes ? ' · prépa '.$stop->subOrder->prep_minutes.' min' : '' }}
                            @else
                                {{ $stop->address }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ \App\Livewire\Courier\TourPage::mapsUrl($stop->latitude ?? $stop->partner?->latitude, $stop->longitude ?? $stop->partner?->longitude, $stop->partner ? trim($stop->partner->name.' '.$stop->partner->landmark) : $stop->address) }}"
                       target="_blank" rel="noopener" class="btn-ghost px-3" aria-label="Itinéraire"><x-client.icon name="pin" class="size-4" /></a>
                    @if ($stop->status->value === 'faite')
                        <span class="grid size-9 place-items-center rounded-full bg-vert-clair text-vert"><x-client.icon name="check" class="size-4" /></span>
                    @elseif ($forMe)
                        <button wire:click="pickUp({{ $stop->id }})" class="btn-primary px-3"
                                @disabled($d->courier_acceptance?->value !== 'acceptee' || $stop->subOrder?->status->value === 'en_attente')>Récupéré</button>
                    @endif
                </div>
            @endforeach

            @if ($mine)
                <h2 class="mt-3 mb-1 text-sm font-extrabold">Client</h2>
                <dl class="grid grid-cols-[110px_1fr] gap-x-2 gap-y-1 text-sm">
                    <dt class="text-gris">Nom</dt><dd class="font-bold">{{ $d->customer_name }}</dd>
                    <dt class="text-gris">Destination</dt><dd>{{ $destination }}</dd>
                    @if ($order?->delivery_instructions)
                        <dt class="text-gris">Instructions</dt><dd>{{ $order->delivery_instructions }}</dd>
                    @endif
                    @if ($d->package_description)
                        <dt class="text-gris">Colis</dt><dd>{{ $d->package_description }}</dd>
                    @endif
                    <dt class="text-gris">À encaisser</dt>
                    <dd class="{{ $d->amount_to_collect ? 'font-extrabold text-rouge' : '' }}">{{ $d->amount_to_collect ? $fcfa($d->amount_to_collect) : 'Rien (déjà payé)' }}</dd>
                </dl>

                <div class="mt-3 grid grid-cols-3 gap-2">
                    <a href="tel:{{ $d->customer_phone }}" class="btn-ghost px-2"><x-client.icon name="phone" class="size-4" />Appeler</a>
                    <a href="{{ \App\Livewire\Courier\TourPage::mapsUrl($dropoff?->latitude, $dropoff?->longitude, $destination) }}" target="_blank" rel="noopener" class="btn-ghost px-2"><x-client.icon name="pin" class="size-4" />Itinéraire</a>
                    <button wire:click="openIncident({{ $d->id }})" class="btn-ghost px-2 text-rouge">Incident</button>
                </div>

                <div class="mt-3">
                    @if ($d->status->value === 'en_livraison')
                        <button wire:click="complete({{ $d->id }})" wire:confirm="{{ $d->amount_to_collect ? 'Confirmez avoir encaissé '.$fcfa($d->amount_to_collect).' et livré la commande.' : 'Confirmer la livraison ?' }}" class="btn-vert w-full py-3.5 text-base">
                            <x-client.icon name="check" class="size-5" />Confirmer la livraison
                        </button>
                    @elseif ($d->courier_acceptance?->value === 'acceptee')
                        <button wire:click="depart({{ $d->id }})" class="btn-jaune w-full py-3.5 text-base" @disabled(! $allPicked)>
                            {{ $allPicked ? 'Partir en livraison' : 'Partir en livraison (récupérez tous les retraits)' }}
                        </button>
                    @endif
                </div>
            @endif

            @if ($d->incidents->where('status.value', '!=', 'resolu')->isNotEmpty())
                <p class="mt-3 text-xs font-bold text-rouge">Incident signalé : {{ $d->incidents->where('status.value', '!=', 'resolu')->last()->type->getLabel() }} — FaiChap s’en occupe.</p>
            @endif
        </article>
    @empty
        <div class="card py-10 text-center">
            <p class="font-extrabold">Aucune course pour le moment</p>
            <p class="mt-1 text-sm text-gris">Restez « En service » : les nouvelles courses apparaissent ici automatiquement.</p>
        </div>
    @endforelse

    {{-- Signalement d'incident --}}
    @if ($incidentFor)
        <div class="fixed inset-0 z-40 flex items-end justify-center bg-encre/50" wire:click.self="$set('incidentFor', null)">
            <form wire:submit="reportIncident" class="w-full max-w-lg rounded-t-3xl bg-white p-5">
                <h3 class="text-lg font-extrabold">Signaler un incident</h3>
                <label class="label mt-3" for="itype">Type</label>
                <select id="itype" wire:model="incidentType" class="input">
                    <option value="">Choisir…</option>
                    @foreach ($incidentTypes as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('incidentType') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                <label class="label mt-3" for="idetails">Détails</label>
                <textarea id="idetails" wire:model="incidentDetails" rows="3" class="input"></textarea>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('incidentFor', null)" class="btn-ghost py-3">Annuler</button>
                    <button class="btn border-0 bg-rouge py-3 text-white">Envoyer à FaiChap</button>
                </div>
            </form>
        </div>
    @endif
</div>
