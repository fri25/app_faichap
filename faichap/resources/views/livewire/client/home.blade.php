<div>
    {{-- Bandeau d'accueil --}}
    <section class="bg-bleu pb-8 text-white">
        <div class="mx-auto max-w-6xl px-4 pt-6">
            <h1 class="text-3xl leading-tight font-extrabold md:text-4xl">Moins d’attente,<br><em class="text-jaune">plus de temps.</em></h1>
            <p class="mt-2 max-w-xl text-white/80">Commandez dans un ou plusieurs restaurants : un seul paiement, une seule livraison, à chaud chez vous.</p>
            <label class="mt-5 flex max-w-xl items-center gap-2 rounded-2xl bg-white px-4 py-3 text-encre shadow-lg">
                <x-client.icon name="search" class="size-5 text-gris" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Un plat, un restaurant…" class="w-full bg-transparent outline-none" aria-label="Rechercher">
            </label>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4">
        {{-- Que voulez-vous manger aujourd'hui ? --}}
        @if ($categories->isNotEmpty())
            <section class="mt-6">
                <h2 class="mb-3 text-lg font-extrabold">Que voulez-vous manger aujourd’hui ?</h2>
                <div class="-mx-4 flex gap-3 overflow-x-auto px-4 pb-2">
                    @foreach ($categories as $cat)
                        @php($image = $cat->getFirstMediaUrl('image', 'thumb'))
                        <button type="button" wire:click="pickCategory(@js($cat->slug))" wire:key="cat-{{ $cat->id }}"
                                class="group flex w-20 shrink-0 flex-col items-center text-center sm:w-24">
                            <span @class([
                                'grid size-18 place-items-center overflow-hidden rounded-full border-4 bg-white text-3xl shadow-sm transition sm:size-20',
                                'border-bleu' => $activeCategory?->id === $cat->id,
                                'border-white group-hover:border-jaune' => $activeCategory?->id !== $cat->id,
                            ])>
                                @if ($image)
                                    <img src="{{ $image }}" alt="" loading="lazy" class="size-full object-cover">
                                @else
                                    <span aria-hidden="true">{{ $cat->icon ?: mb_substr($cat->name, 0, 1) }}</span>
                                @endif
                            </span>
                            <span class="mt-1.5 text-xs leading-tight font-extrabold">{{ $cat->name }}</span>
                            @if ($cat->subtitle)
                                <span class="text-[11px] text-gris">{{ $cat->subtitle }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($browsing)
            {{-- Ventes Flash --}}
            @if ($flash->isNotEmpty())
                <section class="mt-6 rounded-3xl bg-gradient-to-br from-rouge to-orange p-4 text-white sm:p-5"
                         x-data="{
                            end: {{ $flashEndsAt->getTimestampMs() }}, left: '',
                            tick() { const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); this.left = [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60].map(n => String(n).padStart(2, '0')).join(':'); if (s === 0) $wire.$refresh() }
                         }"
                         x-init="tick(); setInterval(() => tick(), 1000)">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 class="flex items-center gap-2 text-xl font-extrabold">⚡ Ventes Flash</h2>
                        <span class="flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-sm font-extrabold tabular-nums">
                            <x-client.icon name="clock" class="size-4" /><span x-text="left"></span>
                        </span>
                    </div>
                    <div class="-mx-4 flex gap-3 overflow-x-auto px-4 pb-1 text-encre sm:-mx-5 sm:px-5">
                        @foreach ($flash as $product)
                            <x-client.product-tile :product="$product" :flash="true" wire:key="flash-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Recommandé pour vous --}}
            @if ($recommended->isNotEmpty())
                <section class="mt-8">
                    <h2 class="text-lg font-extrabold">Recommandé pour vous</h2>
                    <p class="mb-3 text-sm text-gris">Les plats les plus commandés à Natitingou</p>
                    <div class="-mx-4 flex gap-3 overflow-x-auto px-4 pb-1">
                        @foreach ($recommended as $product)
                            <x-client.product-tile :product="$product" wire:key="rec-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Profitez des meilleurs deals --}}
            @if ($deals->isNotEmpty())
                <section class="mt-8">
                    <h2 class="text-lg font-extrabold">Profitez des meilleurs deals</h2>
                    <p class="mb-3 text-sm text-gris">Réductions proposées par nos partenaires</p>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($deals as $product)
                            <x-client.product-card :product="$product" :show-partner="true" wire:key="deal-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            {{-- Résultats d'une recherche ou d'une catégorie --}}
            <div class="mt-6 flex items-center justify-between gap-3">
                <h2 class="text-lg font-extrabold">
                    {{ $activeCategory ? $activeCategory->name : 'Résultats pour « '.$search.' »' }}
                </h2>
                <button wire:click="resetFilters" class="text-sm font-bold text-bleu">Tout voir</button>
            </div>
            @if ($products->isNotEmpty())
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <x-client.product-card :product="$product" :show-partner="true" wire:key="p-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                    @endforeach
                </div>
            @endif
        @endif

        {{-- Restaurants et commerces --}}
        <div class="mt-8 mb-3 flex items-end justify-between" id="restaurants">
            <h2 class="text-lg font-extrabold">{{ $browsing ? 'Tous les restaurants' : 'Restaurants concernés' }}</h2>
            <span class="text-sm text-gris">{{ $partners->count() }} établissement{{ $partners->count() > 1 ? 's' : '' }}</span>
        </div>
        <div class="-mx-4 mb-3 flex gap-2 overflow-x-auto px-4 pb-1">
            <button wire:click="$toggle('openOnly')" @class(['chip', 'chip-on' => $openOnly])>● Ouverts</button>
            @foreach ($types as $value => $label)
                <button wire:click="$set('type', '{{ $type === $value ? '' : $value }}')" @class(['chip', 'chip-on' => $type === $value])>{{ $label }}s</button>
            @endforeach
        </div>

        @if ($partners->isEmpty())
            <div class="card text-center">
                <p class="font-bold">Aucun établissement ne correspond.</p>
                <button wire:click="resetFilters" class="btn-jaune mt-3">Réinitialiser les filtres</button>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($partners as $partner)
                    <a href="{{ route('partner', $partner) }}" wire:navigate wire:key="r-{{ $partner->id }}"
                       @class(['group overflow-hidden rounded-2xl border border-ligne bg-white transition hover:shadow-lg', 'opacity-70' => ! $partner->open_now])>
                        <div class="relative">
                            <x-client.partner-cover :partner="$partner" class="h-32" />
                            <x-client.partner-logo :partner="$partner" class="absolute -bottom-6 left-4 size-14" />
                        </div>
                        <div class="p-4 pt-8">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-extrabold group-hover:text-bleu">{{ $partner->name }}</h3>
                                <span @class(['badge shrink-0', 'bg-vert-clair text-vert' => $partner->open_now, 'bg-fond text-gris' => ! $partner->open_now])>
                                    {{ $partner->open_now ? '● Ouvert' : 'Fermé' }}
                                </span>
                            </div>
                            <p class="text-sm text-gris">{{ $partner->category }}</p>
                            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs font-bold text-gris">
                                <span class="flex items-center gap-1"><x-client.icon name="clock" class="size-3.5" />≈ {{ $partner->default_prep_minutes }} min</span>
                                @if ($partner->zone)
                                    <span class="flex items-center gap-1"><x-client.icon name="pin" class="size-3.5" />{{ $partner->zone->name }}</span>
                                @endif
                                @if ($partner->todayHours())
                                    <span>{{ $partner->todayHours() }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Courses manuelles --}}
        <div class="card mt-8 border-jaune bg-jaune-clair">
            <h3 class="font-extrabold">Un colis, un document, une course personnelle ?</h3>
            <p class="mt-1 text-sm">FaiChap récupère et livre vos colis et documents, et fait vos courses. Écrivez-nous : nous créons la course et vous recevez un lien de suivi.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ \App\Support\ClientContext::whatsappUrl('Bonjour FaiChap, j’ai une demande de livraison.') }}" target="_blank" rel="noopener" class="btn-vert"><x-client.icon name="msg" class="size-4" />WhatsApp</a>
                <a href="tel:{{ preg_replace('/\s/', '', config('faichap.contact.phone')) }}" class="btn-ghost"><x-client.icon name="phone" class="size-4" />{{ config('faichap.contact.phone') }}</a>
            </div>
        </div>
    </div>
</div>
