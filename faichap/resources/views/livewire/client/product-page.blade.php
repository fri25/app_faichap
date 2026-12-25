@push('head')
    {{-- Aperçu des liens (WhatsApp, Facebook…) : la carte horizontale sert d'image et mène au plat. --}}
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="FaiChap">
    <meta property="og:title" content="{{ $product->name }} — {{ $partner->name }}">
    <meta property="og:description" content="{{ $share->offer }} · {{ $product->description ?: 'Livré à Natitingou par FaiChap.' }}">
    <meta property="og:url" content="{{ $share->pageUrl }}">
    <meta property="og:image" content="{{ $share->previewUrl }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $product->name }} — {{ $partner->name }}">
    <meta property="og:locale" content="fr_FR">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ $share->pageUrl }}">
@endpush

<div>
    <section class="plat-scene ciel-{{ $moment }} relative -mt-16 pt-16">
        <div class="mx-auto grid max-w-5xl gap-x-10 px-4 pt-3 md:grid-cols-2 md:pt-8">
            <div class="md:col-span-2">
                <a href="{{ route('partner', $partner) }}" wire:navigate class="inline-flex min-h-9 items-center gap-1 text-sm font-bold"><x-client.icon name="back" class="size-4" />{{ $partner->name }}</a>
            </div>
            <div data-incline class="incline group mx-auto md:my-4">
                <div class="grande-assiette">
                    <x-client.product-image :product="$product" :large="true" :legende="false" class="size-full rounded-full" />
                    {{-- La vapeur est réservée aux plats servis chauds. --}}
                    @if (in_array($product->cuisineCategory?->slug, ['local', 'grill', 'fast', 'pizza', 'petitdej'], true))
                        <span class="vapeur" aria-hidden="true"><i></i><i></i><i></i></span>
                    @endif
                    @if ($product->discountPercent())
                        <span @class(['relief absolute top-3 right-0 grid size-16 rotate-12 place-items-center rounded-full text-lg font-extrabold italic shadow-barre md:size-20 md:text-2xl', 'bg-rouge text-white' => $product->isOnFlashSale(), 'bg-jaune text-encre' => ! $product->isOnFlashSale()])>−{{ $product->discountPercent() }}%</span>
                    @endif
                </div>
            </div>
            <div class="relative pt-5 text-center md:self-center md:pt-0 md:text-left">
                <h1 class="titre-geant text-balance">{{ $product->name }}</h1>
                @if ($product->description)
                    <p class="mt-2 font-bold text-pretty">{{ $product->description }}</p>
                @endif
                {{-- Photo générique du même plat, en attendant celle du restaurant. --}}
                @if ($illustrated)
                    <p class="mt-2 text-xs font-bold opacity-80">Photo d’illustration</p>
                @endif
            </div>
        </div>
    </section>

    <div class="relative mx-auto max-w-5xl px-4">
        <div class="grid gap-x-10 gap-y-5 md:grid-cols-2">
            <div class="card relative -mt-10 rounded-3xl p-5 self-start md:col-start-2 md:-mt-24">
                <div class="flex items-end justify-between gap-3">
                    <x-client.price :product="$product" size="xl" />
                    @if ($product->category)
                        <span class="badge bg-fond text-gris">{{ $product->category->name }}</span>
                    @endif
                </div>
                @if ($product->isOnFlashSale())
                    <p class="mt-1 flex items-center gap-1 text-sm font-bold text-rouge"><x-client.icon name="zap" class="size-4" />Vente flash : plus que {{ $product->runningFlashSale->remaining() }}, jusqu’au {{ $product->runningFlashSale->ends_at->translatedFormat('j F à H:i') }}</p>
                @endif

                @if ($orderable)
                    <form wire:submit="add" class="mt-4 space-y-4">
                        <div>
                            <label class="label" for="note">Instructions (facultatif)</label>
                            <input id="note" wire:model="note" maxlength="200" class="input" placeholder="Ex. : sans piment">
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="flex items-center rounded-full bg-fond">
                                <button type="button" wire:click="$set('qty', {{ max(1, $qty - 1) }})" class="grid size-12 cursor-pointer place-items-center" aria-label="Moins"><x-client.icon name="minus" class="size-4" /></button>
                                <span class="w-7 text-center font-extrabold tabular-nums" aria-live="polite">{{ $qty }}</span>
                                <button type="button" wire:click="$set('qty', {{ min(50, $qty + 1) }})" class="grid size-12 cursor-pointer place-items-center" aria-label="Plus"><x-client.icon name="plus" class="size-4" /></button>
                            </div>
                            <button class="btn-jaune flex-1 rounded-full py-3.5 tabular-nums">Ajouter · {{ number_format($product->priceNow() * $qty, 0, ',', ' ') }} F</button>
                        </div>
                    </form>
                @elseif ($closed)
                    {{-- Lien ouvert hors des heures d'ouverture : le plat existe toujours, il faut juste revenir. --}}
                    <p class="mt-4 rounded-xl bg-jaune-clair p-3 text-sm font-bold">{{ $partner->name }} est fermé pour le moment.@if ($partner->todayHours()) Horaires du jour&nbsp;: {{ $partner->todayHours() }}.@endif</p>
                @else
                    <p class="mt-4 rounded-xl bg-fond p-3 text-sm font-bold text-gris">Ce produit n’est pas disponible pour le moment.</p>
                @endif
            </div>

            {{-- Partage : la carte 9:16 et le lien du plat, tels que l'ami les recevra. --}}
            <div class="card self-start rounded-3xl p-5 md:col-start-1 md:row-start-1 md:mt-5" id="partager"
                 x-data="partagePlat(@js($share->forScript()))">
                <h2 class="titre-carte">Partager ce plat</h2>
                <div class="mt-3 flex items-center gap-4">
                    <img src="{{ $share->cardUrl }}" alt="Carte à partager : {{ $product->name }}" width="1080" height="1920" loading="lazy" x-ref="carte" @load="preparer()"
                         class="aspect-9/16 w-28 shrink-0 rounded-xl bg-bleu object-cover shadow-carte">
                    <div class="min-w-0 text-sm">
                        <p class="text-pretty">Vos amis reçoivent la carte et le lien. Un clic, et ils arrivent sur ce plat pour commander.</p>
                        <p class="mt-2 font-bold break-all text-bleu">{{ $share->displayUrl() }}</p>
                    </div>
                </div>
                {{-- Sans carte prête (iPhone, ordinateur), le bouton est un simple lien WhatsApp : l'aperçu du lien affiche alors la carte. --}}
                <a href="{{ $share->whatsappUrl() }}" target="_blank" rel="noopener" @click="partager($event)" class="btn-vert mt-4 w-full rounded-full py-3.5 text-base">
                    <x-client.icon name="msg" class="size-5" />Partager sur WhatsApp
                </a>
                <div class="mt-2 flex gap-2">
                    <button type="button" x-cloak x-show="copiable" @click="copier()" class="btn-ghost flex-1 rounded-full" x-text="copie ? 'Lien copié' : 'Copier le lien'">Copier le lien</button>
                    <a href="{{ $share->downloadUrl() }}" class="btn-ghost flex-1 rounded-full">Garder l’image</a>
                </div>
                <p class="mt-3 text-xs text-gris">Pour une story ou un statut : gardez l’image, puis collez le lien en légende.</p>
            </div>
        </div>

        {{-- La page ne s'arrête pas là : les autres plats commandables de la maison. --}}
        @if ($others->isNotEmpty())
            <section class="mt-12">
                <h2 class="titre-section mb-3">Aussi chez {{ $partner->name }}</h2>
                <div class="carrousel -mx-4 px-4 pt-1">
                    @foreach ($others as $other)
                        <x-client.product-tile :product="$other" wire:key="autre-{{ $other->id }}" wire:click="addToCart({{ $other->id }})" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
