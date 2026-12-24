<div x-data="{ sheet: null, qty: 1, note: '' }">
    <x-client.partner-cover :partner="$partner" class="h-40 md:h-56" />

    <div class="mx-auto max-w-6xl px-4">
        <div class="card relative -mt-10">
            <div class="flex items-start justify-between gap-3">
                <x-client.partner-logo :partner="$partner" class="size-16" />
                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl font-extrabold">{{ $partner->name }}</h1>
                    <p class="text-sm text-gris">{{ $partner->category }}@if ($partner->zone) · {{ $partner->zone->name }}@endif</p>
                </div>
                <span @class(['badge', 'bg-vert-clair text-vert' => $openNow, 'bg-fond text-gris' => ! $openNow])>{{ $openNow ? '● Ouvert' : 'Fermé' }}</span>
            </div>
            @if ($partner->description)
                <p class="mt-2 text-sm">{{ $partner->description }}</p>
            @endif
            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs font-bold text-gris">
                <span class="flex items-center gap-1"><x-client.icon name="truck" class="size-3.5" />Préparation ≈ {{ $partner->default_prep_minutes }} min</span>
                @if ($partner->todayHours())
                    <span class="flex items-center gap-1"><x-client.icon name="clock" class="size-3.5" />Aujourd’hui {{ $partner->todayHours() }}</span>
                @endif
            </div>
        </div>

        <a href="{{ route('home') }}" wire:navigate class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-bleu"><x-client.icon name="back" class="size-4" />Tous les restaurants</a>

        @unless ($openNow)
            <div class="mt-3 rounded-xl bg-jaune-clair p-3 text-sm font-bold">Cet établissement est fermé pour le moment : les commandes sont désactivées.</div>
        @endunless
        <div class="mt-3 flex items-start gap-2 rounded-xl bg-bleu-clair p-3 text-xs text-bleu-fonce">
            <x-client.icon name="lock" class="size-4" />
            Une question sur un plat ? Contactez FaiChap : le numéro personnel du restaurant n’est pas communiqué.
        </div>

        {{-- Rubriques --}}
        @if ($sections->count() > 1)
            <div class="sticky top-[60px] z-20 -mx-4 mt-4 flex gap-2 overflow-x-auto bg-fond/95 px-4 py-2 backdrop-blur">
                @foreach ($sections->keys() as $name)
                    <a href="#rubrique-{{ \Illuminate\Support\Str::slug($name) }}" class="chip">{{ $name }}</a>
                @endforeach
            </div>
        @endif

        @forelse ($sections as $name => $products)
            <h2 id="rubrique-{{ \Illuminate\Support\Str::slug($name) }}" class="mt-6 mb-3 scroll-mt-32 text-lg font-extrabold">{{ $name }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <div wire:key="prod-{{ $product->id }}" class="cursor-pointer"
                         @click="sheet = @js(['id' => $product->id, 'name' => $product->name, 'desc' => $product->description, 'price' => $product->priceNow(), 'orderable' => $product->isOrderable(), 'url' => route('product', [$partner, $product])]); qty = 1; note = ''">
                        <x-client.product-card :product="$product" wire:click="addToCart({{ $product->id }})" />
                    </div>
                @endforeach
            </div>
        @empty
            <div class="card mt-6 text-center text-gris">Le menu de cet établissement sera bientôt disponible.</div>
        @endforelse
    </div>

    {{-- Fiche produit : quantité et instruction --}}
    <div x-show="sheet" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex items-end justify-center bg-encre/50 md:items-center" @click.self="sheet = null" @keydown.escape.window="sheet = null">
        <div class="w-full max-w-lg rounded-t-3xl bg-white p-5 md:rounded-3xl" x-show="sheet" x-transition>
            <div class="flex items-start justify-between gap-3">
                <h3 class="text-xl font-extrabold" x-text="sheet?.name"></h3>
                <button @click="sheet = null" class="grid size-9 place-items-center rounded-full bg-fond" aria-label="Fermer"><x-client.icon name="x" class="size-4" /></button>
            </div>
            <p class="mt-1 text-sm text-gris" x-text="sheet?.desc"></p>
            <p class="mt-3 text-xl font-extrabold" x-text="(sheet?.price ?? 0).toLocaleString('fr-FR') + ' F'"></p>
            <a :href="sheet?.url" wire:navigate class="mt-1 inline-block text-sm font-bold text-bleu">Voir le plat et le partager ›</a>
            <template x-if="sheet?.orderable">
                <div>
                    <label class="label mt-4" for="note">Instructions (facultatif)</label>
                    <input id="note" x-model="note" maxlength="200" class="input" placeholder="Ex. : sans piment">
                    <div class="mt-4 flex items-center gap-3">
                        <div class="flex items-center rounded-xl border border-ligne">
                            <button @click="qty = Math.max(1, qty - 1)" class="grid size-11 place-items-center" aria-label="Moins"><x-client.icon name="minus" class="size-4" /></button>
                            <span class="w-8 text-center font-extrabold" x-text="qty"></span>
                            <button @click="qty = Math.min(50, qty + 1)" class="grid size-11 place-items-center" aria-label="Plus"><x-client.icon name="plus" class="size-4" /></button>
                        </div>
                        <button class="btn-jaune flex-1 py-3" @click="$wire.addToCart(sheet.id, qty, note); sheet = null">
                            Ajouter · <span x-text="(sheet.price * qty).toLocaleString('fr-FR') + ' F'"></span>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="sheet && ! sheet.orderable">
                <p class="mt-4 rounded-xl bg-fond p-3 text-sm font-bold text-gris">Ce produit n’est pas disponible pour le moment.</p>
            </template>
        </div>
    </div>
</div>
