@php
    $fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA';
    $count = $deliveries->count();
    $maps = \App\Livewire\Courier\TourPage::mapsUrl(...);
@endphp
<div wire:poll.15s
     x-data="{ push: window.FaiChap?.pushState() ?? 'unsupported', sound: false, error: '' }"
     x-init="$wire.$watch('proposedCount', (now, before) => { if (now > before) window.FaiChap?.beep() })"
     x-on:click.window.once="window.FaiChap?.unlockSound(); sound = true">
    <x-client.entete :titre="'Bonjour '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" scene="route" largeur="max-w-2xl" class="entete-basse">
        {{ $count ? $count.' course'.($count > 1 ? 's' : '').' en cours' : 'Prêt à rouler ?' }}
    </x-client.entete>

    <div class="relative mx-auto -mt-8 max-w-2xl space-y-5 px-4">
        {{-- Notifications : une fois par téléphone. Le son se débloque au premier appui sur l'écran. --}}
        <div x-show="push !== 'granted'" x-cloak class="card rounded-3xl">
            <div class="flex items-center gap-3">
                <div class="flex-1">
                    <p class="titre-carte">Ne manquez aucune course</p>
                    <p class="text-sm">Votre téléphone sonne à chaque nouvelle course.</p>
                </div>
                <button class="btn-primary shrink-0 rounded-full px-5 py-3.5" @click="window.FaiChap.enablePush().then(() => push = 'granted').catch(e => error = e.message)">Activer</button>
            </div>
            <p x-show="error" x-text="error" class="mt-2 text-xs font-bold"></p>
        </div>

        @forelse ($deliveries as $d)
            @php
                $mine = $d->courier_id === $courierId;
                $order = $d->order;
                $proposed = $mine && $d->courier_acceptance?->value === 'proposee';
                $accepted = $d->courier_acceptance?->value === 'acceptee';
                $onTheWay = $d->status->value === 'en_livraison';
                $pickups = $d->stops->where('type.value', 'retrait');
                $left = $pickups->where('status.value', '!=', 'faite');
                $dropoff = $d->stops->firstWhere('type.value', 'livraison');
                $destination = $order ? collect([$order->zone_name, $order->landmark, $order->address_details])->filter()->join(' — ') : $d->destination;
                $incident = $d->incidents->where('status.value', '!=', 'resolu')->last();
            @endphp
            <article @class(['card overflow-hidden rounded-3xl p-0', 'course-nouvelle' => $proposed]) wire:key="d-{{ $d->id }}">
                <header @class(['flex items-center justify-between gap-3 px-4 py-3.5', 'bg-bleu text-white' => $proposed, 'bg-bleu-clair' => ! $proposed])>
                    <div class="min-w-0">
                        <h2 class="titre-carte">{{ $proposed ? 'Nouvelle course' : $d->reference }}</h2>
                        <p @class(['text-xs font-bold', 'text-white/80' => $proposed, 'text-gris' => ! $proposed])>{{ $proposed ? $d->reference.' · ' : '' }}{{ $order ? 'Commande '.$order->reference : $d->service_type->getLabel() }}</p>
                    </div>
                    @unless ($proposed)<span class="badge shrink-0 bg-white px-3 py-1 text-bleu-fonce">{{ $d->status->getLabel() }}</span>@endunless
                </header>

                <div class="p-4">
                    @if (! $mine)
                        <p class="mb-4 rounded-2xl bg-jaune-clair px-3 py-2.5 text-sm font-bold">Une étape de cette course vous a été confiée.</p>
                    @elseif ($d->amount_to_collect)
                        <p class="mb-5 flex items-baseline justify-between gap-3 rounded-2xl bg-jaune px-4 py-3">
                            <span class="text-sm font-bold whitespace-nowrap">À encaisser</span><span class="text-xl font-extrabold whitespace-nowrap tabular-nums min-[22rem]:text-2xl">{{ $fcfa($d->amount_to_collect) }}</span>
                        </p>
                    @else
                        <p class="mb-5 flex items-center gap-2 rounded-2xl bg-vert-clair px-4 py-3 text-sm font-bold text-vert"><x-client.icon name="check" class="size-5" />Déjà payé : rien à encaisser</p>
                    @endif

                    {{-- La route : les stands où passer, puis le client. --}}
                    <ol class="etapes etapes-larges">
                        @foreach ($pickups as $stop)
                            @php
                                $done = $stop->status->value === 'faite';
                                $forMe = $stop->courier_id === $courierId || ($stop->courier_id === null && $mine);
                                $sub = $stop->subOrder;
                                $waiting = $sub?->status->value === 'en_attente';
                            @endphp
                            <li @class(['etape-faite' => $done, 'etape-actuelle' => ! $done && $accepted && $stop->is($left->first())]) wire:key="s-{{ $stop->id }}">
                                <span class="etape-point">@if ($done)<x-client.icon name="check" class="size-5" />@else{{ $loop->iteration }}@endif</span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-2 pt-1.5 font-extrabold">
                                        @if ($stop->partner)<span class="rayures" style="--toile: {{ $stop->partner->type->awning() }}" aria-hidden="true"></span>@endif
                                        <span class="min-w-0">{{ $stop->partner?->name ?? $stop->address }}</span>
                                    </p>
                                    @if ($done)
                                        <p class="text-sm text-vert">Récupéré{{ $stop->completed_at ? ' à '.$stop->completed_at->format('H:i') : '' }}</p>
                                    @else
                                        @if ($sub)
                                            <p @class(['text-sm', 'font-bold text-vert' => $sub->status->value === 'prete', 'text-gris' => $sub->status->value !== 'prete'])>
                                                {{ $waiting ? 'Pas encore acceptée par le restaurant' : $sub->status->getLabel() }}{{ $sub->prep_minutes && $sub->status->value !== 'prete' ? ' · '.$sub->prep_minutes.' min environ' : '' }}
                                            </p>
                                        @elseif ($stop->partner?->landmark)
                                            <p class="text-sm text-gris">{{ $stop->partner->landmark }}</p>
                                        @endif
                                        @if ($forMe && ! $proposed)
                                            <div class="mt-2.5 flex gap-2">
                                                <a href="{{ $maps($stop->latitude ?? $stop->partner?->latitude, $stop->longitude ?? $stop->partner?->longitude, $stop->partner ? trim($stop->partner->name.' '.$stop->partner->landmark) : $stop->address) }}"
                                                   target="_blank" rel="noopener" class="btn-ghost min-h-12 flex-1 rounded-full px-2 whitespace-nowrap min-[22rem]:px-3"><x-client.icon name="pin" class="size-5" />Y aller</a>
                                                <button wire:click="pickUp({{ $stop->id }})" class="btn-primary min-h-12 flex-1 rounded-full px-2 whitespace-nowrap min-[22rem]:px-3" @disabled(! $accepted || $waiting)><x-client.icon name="check" class="size-5" />Récupéré</button>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </li>
                        @endforeach

                        @if ($mine)
                            <li @class(['etape-actuelle' => $accepted && $left->isEmpty()])>
                                <span class="etape-point"><x-client.icon name="home" class="size-5" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="pt-1.5 font-extrabold">{{ $d->customer_name }}</p>
                                    <p class="text-sm">{{ $destination }}</p>
                                    @if ($d->package_description)
                                        <p class="mt-1 text-sm"><b>Colis :</b> {{ $d->package_description }}</p>
                                    @endif
                                    @if ($order?->delivery_instructions)
                                        <p class="mt-2 rounded-xl bg-jaune-clair px-3 py-2 text-sm">{{ $order->delivery_instructions }}</p>
                                    @endif
                                    @if (! $proposed)
                                        <div class="mt-2.5 flex gap-2">
                                            <a href="{{ $maps($dropoff?->latitude, $dropoff?->longitude, $destination) }}" target="_blank" rel="noopener" class="btn-ghost min-h-12 flex-1 rounded-full px-2 whitespace-nowrap min-[22rem]:px-3"><x-client.icon name="pin" class="size-5" />Y aller</a>
                                            <a href="tel:{{ $d->customer_phone }}" class="btn-ghost min-h-12 flex-1 rounded-full px-2 whitespace-nowrap min-[22rem]:px-3"><x-client.icon name="phone" class="size-5" />Appeler</a>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endif
                    </ol>

                    {{-- Une seule grande action : la suivante. --}}
                    @if ($proposed)
                        <div class="mt-5 grid gap-2">
                            <button wire:click="accept({{ $d->id }})" class="btn-vert min-h-14 rounded-full text-lg"><x-client.icon name="check" class="size-6" />Accepter la course</button>
                            <button wire:click="decline({{ $d->id }})" wire:confirm="Signaler que vous êtes indisponible pour cette course ?" class="btn min-h-12 rounded-full text-rouge">Je suis indisponible</button>
                        </div>
                    @elseif ($mine)
                        <div class="mt-5 grid gap-1">
                            @if ($onTheWay)
                                <button wire:click="complete({{ $d->id }})" wire:confirm="{{ $d->amount_to_collect ? 'Confirmez avoir encaissé '.$fcfa($d->amount_to_collect).' et livré la commande.' : 'Confirmer la livraison ?' }}" class="btn-vert min-h-14 rounded-full text-lg"><x-client.icon name="check" class="size-6" />C’est livré</button>
                            @elseif ($accepted && $left->isEmpty())
                                <button wire:click="depart({{ $d->id }})" class="btn-jaune min-h-14 rounded-full text-lg"><x-client.icon name="truck" class="size-6" />Partir en livraison</button>
                            @elseif ($accepted)
                                <p class="rounded-full bg-fond px-4 py-3.5 text-center text-sm font-bold text-gris">Encore {{ $left->count() }} retrait{{ $left->count() > 1 ? 's' : '' }} avant de partir</p>
                            @endif
                            @if ($incident)
                                <p class="mt-2 rounded-2xl bg-rouge-clair px-4 py-3 text-sm font-bold text-rouge">Incident signalé : {{ $incident->type->getLabel() }}. FaiChap s’en occupe.</p>
                            @endif
                            <button wire:click="openIncident({{ $d->id }})" class="min-h-11 cursor-pointer text-sm font-bold text-rouge underline underline-offset-4">Signaler un incident</button>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="card rounded-3xl px-6 pt-4 pb-8 text-center">
                <div class="trajet" style="--avance: .42" aria-hidden="true"><img src="/images/entetes/moto.webp" alt="" width="180" height="150" class="trajet-moto"></div>
                <p class="titre-carte mt-6">Aucune course pour le moment</p>
                <p class="mx-auto mt-1 max-w-xs text-sm text-gris">Restez « En service » : les nouvelles courses arrivent ici toutes seules.</p>
            </div>
        @endforelse
    </div>

    {{-- Signalement d'incident --}}
    @if ($incidentFor)
        <div class="fixed inset-0 z-40 flex items-end justify-center bg-encre/60" wire:click.self="$set('incidentFor', null)" x-on:keydown.escape.window="$wire.set('incidentFor', null)">
            <form wire:submit="reportIncident" class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-labelledby="incident-titre">
                <h3 id="incident-titre" class="titre-section">Que se passe-t-il ?</h3>
                <div class="mt-4 grid gap-2">
                    @foreach ($incidentTypes as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="incidentType" value="{{ $value }}" class="peer sr-only">
                            <span class="flex min-h-12 items-center rounded-2xl border-2 border-ligne px-4 font-bold peer-checked:border-bleu peer-checked:bg-bleu-clair peer-checked:text-bleu-fonce peer-focus-visible:ring-3 peer-focus-visible:ring-bleu">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('incidentType') <p class="mt-2 text-sm font-bold text-rouge">{{ $message }}</p> @enderror
                <label class="label mt-4" for="idetails">Détails (facultatif)</label>
                <textarea id="idetails" wire:model="incidentDetails" rows="2" class="input text-base"></textarea>
                <button class="btn mt-4 min-h-14 w-full rounded-full bg-rouge text-lg text-white">Prévenir FaiChap</button>
                <button type="button" wire:click="$set('incidentFor', null)" class="btn mt-1 min-h-12 w-full rounded-full text-gris">Annuler</button>
            </form>
        </div>
    @endif
</div>
