@props(['product', 'flash' => false])
{{-- Vignette verticale des carrousels de l'accueil (ventes flash, recommandations, deals). --}}
@php
    $percent = $product->discountPercent();
    $sale = $product->runningFlashSale;
@endphp
<article {{ $attributes->only('wire:key')->merge(['class' => 'tuile-3d group flex w-42 shrink-0 snap-start flex-col overflow-hidden rounded-3xl bg-white text-encre shadow-carte sm:w-50']) }}>
    <a href="{{ route('product', [$product->partner, $product]) }}" wire:navigate class="relative block" tabindex="-1" aria-hidden="true">
        <x-client.product-image :product="$product" class="aspect-4/3 w-full [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-110" />
        <x-client.discount :product="$product" class="absolute top-2 left-2" />
    </a>
    <div class="flex flex-1 flex-col p-3">
        <a href="{{ route('product', [$product->partner, $product]) }}" wire:navigate class="line-clamp-2 text-sm leading-tight font-extrabold group-hover:text-bleu">{{ $product->name }}</a>
        <p class="mt-0.5 truncate text-xs text-gris">{{ $product->partner->name }}</p>
        @if ($flash && $sale)
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-rouge-clair">
                <div class="h-full rounded-full bg-rouge" style="width: {{ max(8, min(100, round($sale->remaining() / max(1, $sale->stock) * 100))) }}%"></div>
            </div>
            <p class="mt-1 text-xs font-bold text-rouge">Plus que {{ $sale->remaining() }}</p>
        @endif
        <div class="mt-auto flex items-end justify-between gap-2 pt-2">
            <x-client.price :product="$product" class="flex-col !gap-0" />
            <button type="button" {{ $attributes->whereStartsWith('wire:click') }} class="btn-ajout" aria-label="Ajouter {{ $product->name }}">
                <x-client.icon name="plus" class="size-5" />
            </button>
        </div>
    </div>
</article>
