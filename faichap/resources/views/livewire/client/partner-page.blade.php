<div x-data="{ sheet: null, qty: 1, note: '' }">
    {{-- La devanture en 3D, avec les plats en manège. --}}
    <section data-devanture data-heure="{{ $moment }}" wire:ignore.self class="tournee tournee-resto ciel-{{ $moment }} relative -mt-16 overflow-hidden pt-16">
        <div class="tournee-affiche" aria-hidden="true"></div>
        <div wire:ignore data-menu="{{ json_encode($showcase) }}"><canvas aria-hidden="true" class="absolute inset-0 size-full"></canvas></div>
        <span data-repere class="tournee-repere" aria-hidden="true"></span>

        <div class="pointer-events-none relative mx-auto h-full max-w-6xl px-4 pt-3 md:pt-6">
            <div class="md:max-w-sm">
                <a href="{{ route('home') }}" wire:navigate class="pointer-events-auto inline-flex min-h-9 items-center gap-1 text-sm font-bold"><x-client.icon name="back" class="size-4" />Tous les restaurants</a>
                <h1 class="titre-geant mt-1 text-balance">{{ $partner->name }}</h1>
                <p class="mt-2 text-sm font-bold md:text-base">{{ $partner->category }}@if ($partner->zone) · {{ $partner->zone->name }}@endif</p>
                <div class="mt-2 flex flex-wrap gap-1.5 text-encre">
                    <span @class(['badge bg-white', 'text-vert' => $openNow, 'text-rouge' => ! $openNow])>{{ $openNow ? '● Ouvert' : 'Fermé' }}</span>
                    @if ($partner->todayHours())
                        <span class="badge bg-white"><x-client.icon name="clock" class="size-3.5" />{{ $partner->todayHours() }}</span>
                    @endif
                    <span class="badge bg-white max-[359px]:hidden">Prêt en ≈ {{ $partner->default_prep_minutes }} min</span>
                </div>
                @if ($partner->description)
                    <p class="mt-3 hidden text-sm font-bold text-pretty md:block">{{ $partner->description }}</p>
                @endif
            </div>

        </div>

        <aside class="manege" aria-label="Plats en vedette" wire:ignore>
            @if ($showcase['plats'])
                <div class="pointer-events-auto mx-auto flex max-w-md items-center gap-2">
                    <button type="button" data-precedent class="bouton-scene" aria-label="Plat précédent"><x-client.icon name="back" class="size-5" /></button>
                    <div data-fiche class="flex min-w-0 flex-1 items-center gap-2 rounded-3xl bg-white p-2 pl-4 text-encre shadow-barre">
                        <button type="button" data-ouvrir class="min-w-0 flex-1 cursor-pointer text-left leading-tight">
                            <span data-plat class="block truncate text-base font-extrabold">{{ $showcase['plats'][0]['nom'] }}</span>
                            <span data-prix class="block text-sm font-extrabold text-bleu">{{ $showcase['plats'][0]['prix'] }}</span>
                        </button>
                        <button type="button" data-ajouter class="btn-ajout !size-12 disabled:opacity-35" aria-label="Ajouter {{ $showcase['plats'][0]['nom'] }} au panier" @disabled(! $showcase['plats'][0]['commandable'])><x-client.icon name="plus" class="size-6" /></button>
                    </div>
                    <button type="button" data-suivant class="bouton-scene" aria-label="Plat suivant"><x-client.icon name="chevron" class="size-5" /></button>
                </div>
            @endif
            <div class="tournee-outils pointer-events-auto mx-auto mt-1 flex max-w-md items-center justify-center text-xs font-bold">
                <button type="button" data-pause class="flex min-h-9 cursor-pointer items-center px-3"><x-client.icon name="pause" class="icone-pause size-4" /><x-client.icon name="play" class="icone-lecture size-4" /></button>
                <span>{{ $showcase['plats'] ? 'Faites tourner les plats du doigt' : 'Menu bientôt disponible' }}</span>
            </div>
        </aside>
    </section>

    <div class="mx-auto max-w-6xl px-4">
        @unless ($openNow)
            <div class="mt-4 rounded-2xl bg-jaune p-4 text-sm font-bold">Cet établissement est fermé pour le moment&nbsp;: les commandes sont désactivées.</div>
        @endunless

        {{-- Rubriques --}}
        @if ($sections->count() > 1)
            <div class="sticky top-[68px] z-20 -mx-4 mt-2 flex gap-2 overflow-x-auto px-4 py-3 [scrollbar-width:none]">
                @foreach ($sections->keys() as $name)
                    <a href="#rubrique-{{ \Illuminate\Support\Str::slug($name) }}" class="chip shadow-carte">{{ $name }}</a>
                @endforeach
            </div>
        @endif

        @forelse ($sections as $name => $products)
            <h2 id="rubrique-{{ \Illuminate\Support\Str::slug($name) }}" class="titre-section mt-6 mb-3 scroll-mt-32">{{ $name }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <div wire:key="prod-{{ $product->id }}" id="plat-{{ $product->id }}" class="leve-3d cursor-pointer"
                         @click="sheet = @js(['id' => $product->id, 'name' => $product->name, 'desc' => $product->description, 'price' => $product->priceNow(), 'orderable' => $product->isOrderable(), 'url' => route('product', [$partner, $product]), 'image' => \App\Support\DishPhoto::plate($product), 'icon' => $product->cuisineCategory?->icon ?: '🍽️']); qty = 1; note = ''">
                        <x-client.product-card :product="$product" wire:click="addToCart({{ $product->id }})" />
                    </div>
                @endforeach
            </div>
        @empty
            <div class="card mt-6 text-center text-gris">Le menu de cet établissement sera bientôt disponible.</div>
        @endforelse

        @if ($partner->description)
            <p class="mt-8 text-sm text-pretty md:hidden">{{ $partner->description }}</p>
        @endif
        <p class="mt-6 flex items-start gap-2 text-xs text-gris">
            <x-client.icon name="lock" class="size-4" />
            Une question sur un plat ? Contactez FaiChap : le numéro personnel du restaurant n’est pas communiqué.
        </p>
    </div>

    {{-- Fiche produit : quantité et instruction --}}
    <div x-show="sheet" x-cloak x-transition.opacity x-trap.noscroll="sheet !== null" class="fixed inset-0 z-40 flex items-end justify-center bg-encre/60 md:items-center" @click.self="sheet = null" @keydown.escape.window="sheet = null">
        <div class="relative mt-24 w-full max-w-lg rounded-t-4xl bg-white p-5 pt-24 pb-[calc(1.25rem+env(safe-area-inset-bottom))] md:rounded-4xl md:pb-6" x-show="sheet" role="dialog" aria-modal="true" aria-labelledby="fiche-titre"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-1/2" x-transition:enter-end="translate-y-0">
            <div class="assiette-fiche" aria-hidden="true">
                <template x-if="sheet?.image"><img :src="sheet.image" alt="" class="size-full object-cover"></template>
                <template x-if="sheet && ! sheet.image"><span class="text-6xl" x-text="sheet.icon"></span></template>
            </div>
            <button type="button" @click="sheet = null" class="absolute top-4 right-4 grid size-11 cursor-pointer place-items-center rounded-full bg-fond" aria-label="Fermer"><x-client.icon name="x" class="size-5" /></button>
            <h3 id="fiche-titre" class="titre-section text-center" x-text="sheet?.name"></h3>
            <p class="mt-1 text-center text-sm text-pretty text-gris" x-text="sheet?.desc"></p>
            <p class="mt-2 text-center text-2xl font-extrabold text-bleu" x-text="(sheet?.price ?? 0).toLocaleString('fr-FR') + ' F'"></p>
            <template x-if="sheet?.orderable">
                <div>
                    <label class="label mt-4" for="note">Instructions (facultatif)</label>
                    <input id="note" x-model="note" maxlength="200" class="input" placeholder="Ex. : sans piment">
                    <div class="mt-4 flex items-center gap-3">
                        <div class="flex items-center rounded-full bg-fond">
                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="grid size-12 cursor-pointer place-items-center" aria-label="Moins"><x-client.icon name="minus" class="size-4" /></button>
                            <span class="w-7 text-center font-extrabold tabular-nums" x-text="qty" aria-live="polite"></span>
                            <button type="button" @click="qty = Math.min(50, qty + 1)" class="grid size-12 cursor-pointer place-items-center" aria-label="Plus"><x-client.icon name="plus" class="size-4" /></button>
                        </div>
                        <button type="button" class="btn-jaune flex-1 rounded-full py-3.5" @click="$wire.addToCart(sheet.id, qty, note); sheet = null">
                            Ajouter · <span class="tabular-nums" x-text="(sheet.price * qty).toLocaleString('fr-FR') + ' F'"></span>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="sheet && ! sheet.orderable">
                <p class="mt-4 rounded-xl bg-fond p-3 text-center text-sm font-bold text-gris">Ce produit n’est pas disponible pour le moment.</p>
            </template>
            <a :href="sheet?.url" wire:navigate class="mt-4 block text-center text-sm font-bold text-bleu">Voir le plat et le partager ›</a>
        </div>
    </div>
</div>
