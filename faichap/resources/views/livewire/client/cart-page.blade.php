@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA')
<div>
    <x-client.entete titre="Mon panier" scene="panier">
        @if ($groups->isNotEmpty())
            @php($dishes = $groups->flatten(1)->sum('qty'))
            {{ $dishes }} article{{ $dishes > 1 ? 's' : '' }}, {{ $groups->count() }} point{{ $groups->count() > 1 ? 's' : '' }} de retrait, une seule livraison
        @endif
    </x-client.entete>

    <div class="relative mx-auto -mt-6 max-w-6xl px-4">
    @if ($groups->isEmpty())
        <div class="card rounded-3xl py-10 text-center">
            <p class="titre-carte">Votre panier est vide</p>
            <p class="mt-1 text-gris">Ajoutez des plats d’un ou plusieurs restaurants.</p>
            <a href="{{ route('home') }}" wire:navigate class="btn-jaune mt-4 rounded-full px-6 py-3">Voir les restaurants</a>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid gap-4 lg:grid-cols-[1fr_380px] lg:items-start">
            <div>
                @if ($groups->count() > 1)
                    <div class="mb-4 flex items-start gap-2 rounded-2xl bg-white p-3 shadow-carte text-xs text-bleu-fonce">
                        <x-client.icon name="truck" class="size-4" />
                        {{ $groups->count() }} points de retrait : un seul livreur récupère tout avant de venir chez vous. Les frais ne sont jamais multipliés par le nombre de restaurants.
                    </div>
                @endif

                {{-- Lignes : une carte par point de retrait, reliées par la route du livreur --}}
                @foreach ($groups as $i => $lines)
                    @php($partner = $lines->first()->product->partner)
                    <div wire:key="g-{{ $partner->id }}">
                    <div class="card rounded-3xl">
                        <div class="mb-2 flex items-center gap-3">
                            <span class="numero" aria-hidden="true">{{ $i + 1 }}</span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gris">Retrait {{ $i + 1 }}</p>
                                <a href="{{ route('partner', $partner) }}" wire:navigate class="titre-carte block truncate hover:text-bleu">{{ $partner->name }}</a>
                            </div>
                        </div>
                        @foreach ($lines as $line)
                            <div class="flex items-center gap-3 border-t border-ligne py-2.5" wire:key="l-{{ $line->product->id }}">
                                <x-client.product-image :product="$line->product" class="size-14 shrink-0 rounded-full ring-4 ring-fond" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold">{{ $line->product->name }}</p>
                                    <p class="text-xs text-gris">{{ number_format($line->unitPrice(), 0, ',', ' ') }} F</p>
                                    @if ($line->note)
                                        <p class="text-xs text-bleu">Note : {{ $line->note }}</p>
                                    @endif
                                    @unless ($line->orderable())
                                        <p class="text-xs font-bold text-rouge">Plus disponible — retirez-le pour commander</p>
                                    @endunless
                                </div>
                                <div class="flex items-center rounded-full bg-fond">
                                    <button type="button" wire:click="decrement({{ $line->product->id }})" class="grid size-10 cursor-pointer place-items-center" aria-label="Moins : {{ $line->product->name }}"><x-client.icon name="minus" class="size-4" /></button>
                                    <span class="w-5 text-center text-sm font-extrabold tabular-nums">{{ $line->qty }}</span>
                                    <button type="button" wire:click="increment({{ $line->product->id }})" class="grid size-10 cursor-pointer place-items-center" aria-label="Plus : {{ $line->product->name }}"><x-client.icon name="plus" class="size-4" /></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="troncon" aria-hidden="true"></div>
                    </div>
                @endforeach

                {{-- Identité --}}
                <div class="card rounded-3xl">
                    <h2 class="titre-carte mb-3 flex items-center gap-3"><span class="numero numero-bleu"><x-client.icon name="user" class="size-4" /></span>Qui commande ?</h2>
                    @guest
                        <p class="mb-3 text-xs text-gris">Pas besoin de compte : nom et téléphone suffisent. <a href="{{ route('login') }}" wire:navigate class="font-bold text-bleu">Se connecter</a> pour retrouver ses adresses.</p>
                    @endguest
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="name">Nom</label>
                            <input id="name" wire:model="customerName" class="input" autocomplete="name">
                            @error('customerName') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="phone">Téléphone</label>
                            <input id="phone" wire:model="customerPhone" class="input" inputmode="tel" autocomplete="tel" placeholder="01 XX XX XX XX">
                            @error('customerPhone') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Adresse --}}
                <div class="troncon" aria-hidden="true"></div>
                <div class="card rounded-3xl" x-data="{ locating: false }">
                    <h2 class="titre-carte mb-3 flex items-center gap-3"><span class="numero numero-bleu"><x-client.icon name="home" class="size-4" /></span>Où livrer ?</h2>
                    @if ($addresses->isNotEmpty())
                        <label class="label" for="addr">Mes adresses</label>
                        <select id="addr" wire:model.live="addressId" class="input mb-3">
                            @foreach ($addresses as $a)
                                <option value="{{ $a->id }}">{{ $a->label }} — {{ $a->zone?->name }}{{ $a->landmark ? ' · '.$a->landmark : '' }}</option>
                            @endforeach
                            <option value="">Autre adresse…</option>
                        </select>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="zone">Quartier</label>
                            <select id="zone" wire:model.live="zoneId" class="input">
                                @foreach ($zones as $z)
                                    <option value="{{ $z->id }}">{{ $z->name }}{{ $z->supplement ? ' (+'.$z->supplement.' F)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="landmark">Repère géographique</label>
                            <input id="landmark" wire:model="landmark" class="input" placeholder="Ex. : près de la pharmacie, portail bleu">
                        </div>
                        <div>
                            <label class="label" for="details">Indication complémentaire</label>
                            <input id="details" wire:model="addressDetails" class="input" placeholder="Rue, maison, étage…">
                        </div>
                        <div>
                            <label class="label" for="instr">Instructions pour le livreur</label>
                            <input id="instr" wire:model="instructions" class="input" placeholder="Ex. : appelez en arrivant">
                        </div>
                    </div>
                    <div class="mt-3 text-sm">
                        @if ($latitude)
                            <span class="font-bold text-vert">✓ Position partagée</span>
                            <button type="button" wire:click="clearPosition" class="ml-2 text-xs font-bold text-gris underline">Retirer</button>
                        @else
                            <button type="button" class="font-bold text-bleu" :disabled="locating"
                                    @click="locating = true; navigator.geolocation?.getCurrentPosition(p => { $wire.setPosition(p.coords.latitude, p.coords.longitude); locating = false }, () => { locating = false; $dispatch('toast', { text: 'Position non autorisée' }) })">
                                <span class="flex min-h-9 cursor-pointer items-center gap-1.5"><x-client.icon name="pin" class="size-4" /><span x-text="locating ? 'Localisation…' : 'Partager ma position GPS (facultatif)'"></span></span>
                            </button>
                        @endif
                    </div>
                    @auth
                        @if ($addressId === null)
                            <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="saveAddress" class="size-4 accent-bleu"> Enregistrer cette adresse</label>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Récapitulatif et paiement --}}
            <div class="space-y-4 lg:sticky lg:top-20">
                <div class="ticket">
                    <h2 class="titre-carte">Récapitulatif</h2>
                    <hr>
                    <dl class="space-y-1.5 text-sm tabular-nums">
                        <div class="flex justify-between"><dt>Produits</dt><dd class="font-bold">{{ $fcfa($summary['products']) }}</dd></div>
                        <div class="flex justify-between text-gris"><dt>Livraison de base</dt><dd>{{ $fcfa($summary['fee']['base']) }}</dd></div>
                        @if ($summary['fee']['extra_pickups'])
                            <div class="flex justify-between text-gris"><dt>Retraits supplémentaires ({{ $summary['pickups'] - 1 }})</dt><dd>{{ $fcfa($summary['fee']['extra_pickups']) }}</dd></div>
                        @endif
                        @if ($summary['fee']['zone'])
                            <div class="flex justify-between text-gris"><dt>Supplément de quartier</dt><dd>{{ $fcfa($summary['fee']['zone']) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt>Frais de livraison</dt><dd class="font-bold">{{ $fcfa($summary['fee']['total']) }}</dd></div>
                        <div class="flex justify-between border-t-2 border-dashed border-ligne pt-3 text-xl font-extrabold"><dt>Total à payer</dt><dd>{{ $fcfa($summary['total']) }}</dd></div>
                    </dl>
                </div>

                <div class="card rounded-3xl">
                    <h2 class="titre-carte mb-3 flex items-center gap-3"><span class="numero numero-bleu"><x-client.icon name="lock" class="size-4" /></span>Paiement</h2>
                    <div class="space-y-2">
                        @foreach ($methods as $value => $label)
                            <label @class(['flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-3.5 text-sm font-bold', 'border-bleu bg-bleu-clair' => $paymentMethod === $value, 'border-ligne' => $paymentMethod !== $value])>
                                <input type="radio" wire:model.live="paymentMethod" value="{{ $value }}" class="accent-bleu"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @if ($paymentMethod !== 'especes')
                        <p class="mt-2 text-xs text-gris">Après la commande, vous recevrez le numéro marchand FaiChap. Votre paiement sera validé dès réception.</p>
                    @endif

                    @if ($terms)
                        <label class="mt-4 flex items-start gap-2 text-sm">
                            <input type="checkbox" wire:model="acceptTerms" class="mt-0.5 size-4 accent-bleu">
                            <span>J’accepte les <a href="{{ route('terms') }}" target="_blank" class="font-bold text-bleu underline">conditions générales</a> <span class="text-xs text-gris">(version {{ $terms->version }} — date et heure enregistrées)</span></span>
                        </label>
                        @error('acceptTerms') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                    @endif

                    @error('order')
                        <p class="mt-3 rounded-xl bg-rouge-clair p-3 text-sm font-bold text-rouge">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="btn-jaune mt-4 w-full rounded-full py-4 text-base" @disabled($summary['unavailable'] > 0) wire:loading.attr="disabled" wire:target="placeOrder">
                        <span wire:loading.remove wire:target="placeOrder">Commander · {{ $fcfa($summary['total']) }}</span>
                        <span wire:loading wire:target="placeOrder">Envoi de la commande…</span>
                    </button>
                </div>
            </div>
        </form>
    @endif
    </div>
</div>
