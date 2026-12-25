<div>
    <x-client.entete :titre="'Bonjour '.\Illuminate\Support\Str::before(auth()->user()->name, ' ')" scene="maison" largeur="max-w-3xl">{{ \App\Support\Phone::format(auth()->user()->phone) }}</x-client.entete>

    <div class="relative mx-auto -mt-6 max-w-3xl px-4">
    <div class="card flex items-center gap-2 rounded-full p-2">
        @foreach (['profil' => 'Profil', 'adresses' => 'Adresses'] as $key => $label)
            <button wire:click="$set('tab', '{{ $key }}')" @class(['chip', 'chip-on' => $tab === $key])>{{ $label }}</button>
        @endforeach
        <a href="{{ route('orders') }}" wire:navigate class="chip">Commandes</a>
    </div>

    @if ($tab === 'profil')
        <form wire:submit="saveProfile" class="card mt-4 space-y-4 rounded-3xl p-5">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nom</label>
                    <input id="name" wire:model="name" class="input">
                    @error('name') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="email">E-mail (facultatif)</label>
                    <input id="email" type="email" wire:model="email" class="input">
                    @error('email') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="phone2">2ᵉ numéro joignable (WhatsApp ou proche)</label>
                    <input id="phone2" wire:model="secondPhone" class="input" inputmode="tel">
                    @error('secondPhone') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="pay">Moyen de paiement habituel</label>
                    <select id="pay" wire:model="preferredPayment" class="input">
                        <option value="">—</option>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <p class="label">Préférences alimentaires et de livraison</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($preferences as $pref)
                        <label class="cursor-pointer">
                            <input type="checkbox" wire:model.live="foodPreferences" value="{{ $pref }}" class="peer sr-only">
                            <span class="chip peer-checked:chip-on">{{ $pref }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="label" for="instr">Instructions de livraison habituelles</label>
                <textarea id="instr" wire:model="deliveryInstructions" rows="2" class="input" placeholder="Pré-remplies à chaque commande"></textarea>
            </div>
            <div>
                <p class="label">Être prévenu du suivi de mes commandes par</p>
                <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="notifyWhatsapp" class="size-4 accent-bleu"> WhatsApp</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" wire:model="notifySms" class="size-4 accent-bleu"> SMS (si WhatsApp est désactivé ou ne passe pas)</label>
                <p class="mt-1 text-xs text-gris">Sans aucun des deux, suivez vos commandes depuis « Mes commandes ».</p>
            </div>
            <button class="btn-primary w-full rounded-full py-3.5 sm:w-auto sm:px-8">Enregistrer</button>
        </form>
    @else
        <div class="mt-4 space-y-3">
            @forelse ($addresses as $address)
                <div class="card flex items-center justify-between gap-3 rounded-3xl" wire:key="a-{{ $address->id }}">
                    <div>
                        <p class="font-bold">{{ $address->label }} @if ($address->is_default)<span class="badge bg-vert-clair text-vert">Par défaut</span>@endif</p>
                        <p class="text-sm text-gris">{{ $address->zone?->name }}{{ $address->landmark ? ' — '.$address->landmark : '' }}{{ $address->details ? ' · '.$address->details : '' }}</p>
                    </div>
                    <div class="flex gap-1">
                        @unless ($address->is_default)
                            <button wire:click="makeDefault({{ $address->id }})" class="btn-ghost px-3 text-xs">Par défaut</button>
                        @endunless
                        <button wire:click="deleteAddress({{ $address->id }})" wire:confirm="Supprimer cette adresse ?" class="btn-ghost px-3" aria-label="Supprimer"><x-client.icon name="trash" class="size-4" /></button>
                    </div>
                </div>
            @empty
                <div class="card rounded-3xl text-center text-gris">Aucune adresse enregistrée.</div>
            @endforelse

            <form wire:submit="addAddress" class="card grid gap-3 rounded-3xl p-5 sm:grid-cols-2">
                <h2 class="titre-carte sm:col-span-2">Ajouter une adresse</h2>
                <div><label class="label" for="al">Nom</label><input id="al" wire:model="addrLabel" class="input"></div>
                <div>
                    <label class="label" for="az">Quartier</label>
                    <select id="az" wire:model="addrZone" class="input">
                        @foreach ($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="alm">Repère</label><input id="alm" wire:model="addrLandmark" class="input">
                    @error('addrLandmark') <p class="mt-1 text-xs text-rouge">{{ $message }}</p> @enderror
                </div>
                <div><label class="label" for="ad">Indication complémentaire</label><input id="ad" wire:model="addrDetails" class="input"></div>
                <button class="btn-jaune rounded-full py-3.5 sm:col-span-2">Enregistrer l’adresse</button>
            </form>
        </div>
    @endif

    <button type="button" wire:click="logout" class="mx-auto mt-6 block min-h-11 cursor-pointer px-4 text-sm font-bold text-gris hover:text-rouge">Déconnexion</button>
    </div>
</div>
