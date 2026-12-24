@push('head')
    {{-- Aperçu des liens (WhatsApp, Facebook…) : la carte 9:16 sert d'image. --}}
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="FaiChap">
    <meta property="og:title" content="{{ $product->name }} — {{ $partner->name }}">
    <meta property="og:description" content="{{ $price }} · {{ $product->description ?: 'Livré à Natitingou par FaiChap.' }}">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:image" content="{{ $cardUrl }}">
    <meta property="og:image:width" content="1080">
    <meta property="og:image:height" content="1920">
    <meta property="og:locale" content="fr_FR">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ $pageUrl }}">
@endpush

<div class="mx-auto max-w-5xl px-4 pt-6">
    <a href="{{ route('partner', $partner) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-bold text-bleu"><x-client.icon name="back" class="size-4" />{{ $partner->name }}</a>

    <div class="mt-4 grid gap-6 md:grid-cols-2">
        <x-client.product-image :product="$product" :large="true" class="aspect-square w-full rounded-3xl" />

        <div>
            <p class="text-sm font-bold text-gris">{{ $product->category?->name }}</p>
            <h1 class="text-3xl leading-tight font-extrabold">{{ $product->name }}</h1>
            <a href="{{ route('partner', $partner) }}" wire:navigate class="mt-1 inline-block font-bold text-bleu">{{ $partner->name }}</a>
            @if ($product->description)
                <p class="mt-3 text-gris">{{ $product->description }}</p>
            @endif
            <div class="mt-4 flex items-center gap-3">
                <x-client.price :product="$product" size="xl" />
                @if ($product->discountPercent())
                    <span @class(['badge text-sm text-white', 'bg-rouge' => $product->isOnFlashSale(), 'bg-encre' => ! $product->isOnFlashSale()])>−{{ $product->discountPercent() }} %{{ $product->isOnFlashSale() ? ' · vente flash' : '' }}</span>
                @endif
            </div>
            @if ($product->isOnFlashSale())
                <p class="mt-1 text-sm font-bold text-rouge">⚡ Plus que {{ $product->runningFlashSale->remaining() }} jusqu’au {{ $product->runningFlashSale->ends_at->translatedFormat('j F à H:i') }}</p>
            @endif

            @if ($orderable)
                <form wire:submit="add" class="mt-5 space-y-3">
                    <div>
                        <label class="label" for="note">Instructions (facultatif)</label>
                        <input id="note" wire:model="note" maxlength="200" class="input" placeholder="Ex. : sans piment">
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center rounded-xl border border-ligne bg-white">
                            <button type="button" wire:click="$set('qty', {{ max(1, $qty - 1) }})" class="grid size-11 place-items-center" aria-label="Moins"><x-client.icon name="minus" class="size-4" /></button>
                            <span class="w-8 text-center font-extrabold">{{ $qty }}</span>
                            <button type="button" wire:click="$set('qty', {{ min(50, $qty + 1) }})" class="grid size-11 place-items-center" aria-label="Plus"><x-client.icon name="plus" class="size-4" /></button>
                        </div>
                        <button class="btn-jaune flex-1 py-3">Ajouter · {{ number_format($product->priceNow() * $qty, 0, ',', ' ') }} F</button>
                    </div>
                </form>
            @else
                <p class="mt-5 rounded-xl bg-fond p-3 text-sm font-bold text-gris">Ce produit n’est pas disponible pour le moment.</p>
            @endif

            {{-- Partage de la carte 9:16 --}}
            <div class="card mt-6" x-data="{ busy: false }">
                <h2 class="font-extrabold">Partager ce plat</h2>
                <p class="mt-1 text-sm text-gris">Une image prête pour votre statut WhatsApp, vos stories Instagram ou Facebook.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" class="btn-primary" :disabled="busy"
                            @click="busy = true; window.FaiChapShare({ image: @js($cardUrl), url: @js($pageUrl), text: @js($shareText), filename: @js('faichap-'.$product->slug.'.jpg') }).finally(() => busy = false)">
                        <x-client.icon name="layers" class="size-4" /><span x-text="busy ? 'Préparation…' : 'Partager l’image'"></span>
                    </button>
                    <a href="https://wa.me/?text={{ rawurlencode($shareText.' '.$pageUrl) }}" target="_blank" rel="noopener" class="btn-vert"><x-client.icon name="msg" class="size-4" />Envoyer le lien</a>
                    <a href="{{ $cardUrl }}?telecharger=1" class="btn-ghost">Télécharger</a>
                </div>
            </div>
        </div>
    </div>
</div>
