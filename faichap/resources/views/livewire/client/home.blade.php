<div>
    @include('livewire.client.tournee')

    <div class="mx-auto max-w-6xl px-4">
        {{-- Que voulez-vous manger aujourd'hui ? --}}
        @if ($categories->isNotEmpty())
            {{-- Bande sans fin : le groupe est répété à gauche et à droite pour remplir la largeur (demi-largeur : 576 px).
                 Seul le groupe central, qui part du milieu, est lu par les lecteurs d'écran et accessible au clavier. --}}
            @php($before = (int) ceil(530 / ($categories->count() * 104)))
            @php($copies = $before + 1 + (int) ceil(630 / ($categories->count() * 104)))
            <section class="mt-4">
                <h2 class="titre-section mb-4 text-center">Que voulez-vous manger aujourd’hui ?</h2>
                <div data-defile @class(['defile -mx-4', 'defile-fixe' => $activeCategory])>
                    <div class="defile-piste" style="--copies: {{ $copies }}; --avant: {{ $before }}; --duree: {{ $categories->count() * 3.2 }}s">
                        @for ($copy = 0; $copy < $copies; $copy++)
                            <div class="defile-groupe" wire:key="cats-{{ $copy }}" @if ($copy !== $before) aria-hidden="true" @endif>
                                @foreach ($categories as $cat)
                                    @php($image = $cat->getFirstMediaUrl('image', 'thumb') ?: \App\Support\DishPhoto::forCategory($cat))
                                    <button type="button" wire:click="pickCategory(@js($cat->slug))" wire:key="cat-{{ $copy }}-{{ $cat->id }}"
                                            aria-pressed="{{ $activeCategory?->id === $cat->id ? 'true' : 'false' }}" @if ($copy !== $before) tabindex="-1" @endif
                                            class="group flex w-22 shrink-0 cursor-pointer flex-col items-center text-center sm:w-24">
                                        <span @class([
                                            'soucoupe grid size-20 place-items-center overflow-hidden rounded-full border-4 bg-white text-3xl sm:size-22',
                                            'border-bleu' => $activeCategory?->id === $cat->id,
                                            'border-white group-hover:border-jaune' => $activeCategory?->id !== $cat->id,
                                        ])>
                                            @if ($image)
                                                <img src="{{ $image }}" alt="" draggable="false" class="size-full object-cover">
                                            @else
                                                <span aria-hidden="true">{{ $cat->icon ?: mb_substr($cat->name, 0, 1) }}</span>
                                            @endif
                                        </span>
                                        <span class="mt-1.5 text-xs leading-tight font-extrabold">{{ $cat->name }}</span>
                                        @if ($cat->subtitle)
                                            <span class="mt-0.5 text-[10px] font-bold tracking-wide text-gris uppercase">{{ $cat->subtitle }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endfor
                    </div>
                </div>
            </section>
        @endif

        @if ($browsing)
            {{-- Ventes Flash --}}
            @if ($flash->isNotEmpty())
                <section class="bande bande-rouge mt-12 text-white"
                         wire:key="flash-{{ $flashEndsAt->getTimestamp() }}"
                         x-data="{
                            end: {{ $flashEndsAt->getTimestampMs() }}, left: '', timer: null,
                            init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000) },
                            destroy() { clearInterval(this.timer) },
                            tick() { const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); this.left = [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60].map(n => String(n).padStart(2, '0')).join(':'); if (s === 0) { clearInterval(this.timer); $wire.$refresh() } }
                         }">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 class="titre-section flex items-center gap-2"><x-client.icon name="zap" class="size-7 text-jaune" />Ventes Flash</h2>
                        <span class="flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-sm font-extrabold text-rouge tabular-nums">
                            <x-client.icon name="clock" class="size-4" /><span x-text="left"></span>
                        </span>
                    </div>
                    <div class="carrousel -mx-4 px-4 pt-2 pb-5">
                        @foreach ($flash as $product)
                            <x-client.product-tile :product="$product" :flash="true" wire:key="flash-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Recommandé pour vous --}}
            @if ($recommended->isNotEmpty())
                <section class="leve-3d mt-12">
                    <h2 class="titre-section">Recommandé pour vous</h2>
                    <p class="mb-3 text-sm text-gris">Les plats les plus commandés à Natitingou</p>
                    <div class="carrousel -mx-4 px-4 pt-1">
                        @foreach ($recommended as $product)
                            <x-client.product-tile :product="$product" wire:key="rec-{{ $product->id }}" wire:click="addToCart({{ $product->id }})" />
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Profitez des meilleurs deals --}}
            @if ($deals->isNotEmpty())
                <section class="bande bande-jaune mt-16">
                    <h2 class="titre-section">Profitez des meilleurs deals</h2>
                    <p class="mb-3 text-sm text-encre">Réductions proposées par nos partenaires</p>
                    <div class="carrousel -mx-4 px-4 pt-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-3">
                        @foreach ($deals as $product)
                            <div class="w-76 shrink-0 snap-start sm:w-auto" wire:key="deal-{{ $product->id }}">
                                <x-client.product-card :product="$product" :show-partner="true" wire:click="addToCart({{ $product->id }})" />
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            {{-- Résultats d'une recherche ou d'une catégorie --}}
            <div class="mt-6 flex scroll-mt-20 items-center justify-between gap-3" id="resultats">
                <h2 class="titre-section">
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
        <div class="mt-14 mb-3 flex scroll-mt-20 items-end justify-between" id="restaurants">
            <h2 class="titre-section">{{ $browsing ? 'Tous les restaurants' : 'Restaurants concernés' }}</h2>
            <span class="shrink-0 text-sm text-gris">{{ $partners->count() }} établissement{{ $partners->count() > 1 ? 's' : '' }}</span>
        </div>
        <div class="-mx-4 sans-barre mb-3 flex gap-2 px-4 pb-1">
            <button wire:click="$toggle('openOnly')" @class(['chip', 'chip-on' => $openOnly])>● Ouverts</button>
            {{-- Filtres et légende à la fois : chaque type a la couleur de ses stands. --}}
            @foreach ($types as $kind)
                <button wire:click="$set('type', '{{ $type === $kind->value ? '' : $kind->value }}')" @class(['chip', 'chip-on' => $type === $kind->value])>
                    <span class="rayures" style="--toile: {{ $kind->awning() }}" aria-hidden="true"></span>{{ $kind->plural() }}
                </button>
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
                    <a href="{{ route('partner', $partner) }}" wire:navigate wire:key="r-{{ $partner->id }}" data-incline
                       @class(['devanture incline group', 'devanture-fermee' => ! $partner->open_now])>
                        <div class="relative">
                            <div class="relative h-42 overflow-hidden">
                                <x-client.partner-cover :partner="$partner" class="h-full" />
                                <div class="rideau" aria-hidden="true"></div>
                            </div>
                            <div class="auvent" style="--toile: {{ $partner->type->awning() }}" aria-hidden="true"></div>
                            <x-client.partner-logo :partner="$partner" class="relief absolute -bottom-6 left-4 size-14" />
                        </div>
                        <div class="p-4 pt-8">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg leading-tight font-extrabold text-bleu">{{ $partner->name }}</h3>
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
        <div class="leve-3d mt-14 overflow-hidden rounded-3xl bg-bleu text-white md:flex">
            <img src="{{ \App\Support\DishPhoto::url('courses-express', true) }}" alt="" loading="lazy" class="h-40 w-full object-cover md:h-auto md:w-2/5">
            <div class="p-5 md:self-center">
            <h3 class="text-xl leading-tight font-extrabold italic">Un colis, un document, une course personnelle ?</h3>
            <p class="mt-1 text-sm">FaiChap récupère et livre vos colis et documents, et fait vos courses. Écrivez-nous : nous créons la course et vous recevez un lien de suivi.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ \App\Support\ClientContext::whatsappUrl('Bonjour FaiChap, j’ai une demande de livraison.') }}" target="_blank" rel="noopener" class="btn-vert"><x-client.icon name="msg" class="size-4" />WhatsApp</a>
                <a href="tel:{{ preg_replace('/\s/', '', config('faichap.contact.phone')) }}" class="btn-ghost"><x-client.icon name="phone" class="size-4" />{{ config('faichap.contact.phone') }}</a>
            </div>
            </div>
        </div>
    </div>
</div>
