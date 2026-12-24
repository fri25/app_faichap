@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' FCFA')
<div class="mx-auto max-w-6xl px-4 pt-6">
    <h1 class="mb-4 text-2xl font-extrabold">Mon panier</h1>

    @if ($groups->isEmpty())
        <div class="card py-10 text-center">
            <p class="text-lg font-extrabold">Votre panier est vide</p>
            <p class="mt-1 text-gris">Ajoutez des plats d’un ou plusieurs restaurants.</p>
            <a href="{{ route('home') }}" wire:navigate class="btn-jaune mt-4">Voir les restaurants</a>
        </div>
    @else
        <form wire:submit="placeOrder" class="grid gap-4 lg:grid-cols-[1fr_380px] lg:items-start">
            <div class="space-y-4">
                {{-- Lignes, une carte par point de retrait --}}
                @foreach ($groups as $i => $lines)
                    @php($partner = $lines->first()->product->partner)
                    <div class="card" wire:key="g-{{ $partner->id }}">
                        <div class="mb-2 flex items-center justify-between">
                            <a href="{{ route('partner', $partner) }}" wire:navigate class="font-extrabold hover:text-bleu">{{ $partner->name }}</a>
                            <span class="badge bg-bleu-clair text-bleu">Retrait {{ $i + 1 }}</span>
                        </div>
                        @foreach ($lines as $line)
                            <div class="flex items-center gap-3 border-t border-ligne py-2.5" wire:key="l-{{ $line->product->id }}">
                                <x-client.product-image :product="$line->product" class="size-14 shrink-0 rounded-xl" />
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
                                <div class="flex items-center rounded-xl border border-ligne">
                                    <button type="button" wire:click="decrement({{ $line->product->id }})" class="grid size-9 place-items-center" aria-label="Moins"><x-client.icon name="minus" class="size-4" /></button>
                                    <span class="w-6 text-center text-sm font-extrabold">{{ $line->qty }}</span>
                                    <button type="button" wire:click="increment({{ $line->product->id }})" class="grid size-9 place-items-center" aria-label="Plus"><x-client.icon name="plus" class="size-4" /></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach

                @if ($groups->count() > 1)
                    <div class="flex items-start gap-2 rounded-xl bg-bleu-clair p-3 text-xs text-bleu-fonce">
                        <x-client.icon name="layers" class="size-4" />
                        {{ $groups->count() }} points de retrait : un seul livreur récupère tout avant de venir chez vous. Les frais ne sont jamais multipliés par le nombre de restaurants.
                    </div>
                @endif

                {{-- 1. Identité --}}
                <div class="card">
                    <h2 class="mb-3 font-extrabold">1. Qui commande ?</h2>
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

                {{-- 2. Adresse --}}
                <div class="card" x-data="{ locating: false }">
                    <h2 class="mb-3 font-extrabold">2. Où livrer ?</h2>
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
                                <span x-text="locating ? 'Localisation…' : '📍 Partager ma position GPS (facultatif)'"></span>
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
                <div class="card">
                    <h2 class="mb-2 font-extrabold">Récapitulatif</h2>
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt>Produits</dt><dd class="font-bold">{{ $fcfa($summary['products']) }}</dd></div>
                        <div class="flex justify-between text-gris"><dt>Livraison de base</dt><dd>{{ $fcfa($summary['fee']['base']) }}</dd></div>
                        @if ($summary['fee']['extra_pickups'])
                            <div class="flex justify-between text-gris"><dt>Retraits supplémentaires ({{ $summary['pickups'] - 1 }})</dt><dd>{{ $fcfa($summary['fee']['extra_pickups']) }}</dd></div>
                        @endif
                        @if ($summary['fee']['zone'])
                            <div class="flex justify-between text-gris"><dt>Supplément de quartier</dt><dd>{{ $fcfa($summary['fee']['zone']) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt>Frais de livraison</dt><dd class="font-bold">{{ $fcfa($summary['fee']['total']) }}</dd></div>
                        <div class="flex justify-between border-t border-ligne pt-2 text-base font-extrabold"><dt>Total à payer</dt><dd>{{ $fcfa($summary['total']) }}</dd></div>
                    </dl>
                </div>

                <div class="card">
                    <h2 class="mb-3 font-extrabold">3. Paiement</h2>
                    <div class="space-y-2">
                        @foreach ($methods as $value => $label)
                            <label @class(['flex cursor-pointer items-center gap-3 rounded-xl border p-3 text-sm font-bold', 'border-bleu bg-bleu-clair' => $paymentMethod === $value, 'border-ligne' => $paymentMethod !== $value])>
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

                    <button type="submit" class="btn-jaune mt-4 w-full py-3 text-base" @disabled($summary['unavailable'] > 0) wire:loading.attr="disabled" wire:target="placeOrder">
                        <span wire:loading.remove wire:target="placeOrder">Commander · {{ $fcfa($summary['total']) }}</span>
                        <span wire:loading wire:target="placeOrder">Envoi de la commande…</span>
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>
