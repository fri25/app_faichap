@props(['product', 'flash' => false])
{{-- Vignette verticale des carrousels de l'accueil (ventes flash, recommandations, deals). --}}
@php
    $percent = $product->discountPercent();
    $sale = $product->runningFlashSale;
@endphp
<article {{ $attributes->only('wire:key')->merge(['class' => 'flex w-44 shrink-0 flex-col overflow-hidden rounded-2xl border border-ligne bg-white sm:w-48']) }}>
    <a href="{{ route('product', [$product->partner, $product]) }}" wire:navigate class="relative block">
        <x-client.product-image :product="$product" class="aspect-square w-full" />
        @if ($percent)
            <span @class(['badge absolute top-2 left-2 text-white', 'bg-rouge' => $product->isOnFlashSale(), 'bg-encre' => ! $product->isOnFlashSale()])>−{{ $percent }} %</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-3">
        <a href="{{ route('product', [$product->partner, $product]) }}" wire:navigate class="line-clamp-2 text-sm leading-tight font-extrabold">{{ $product->name }}</a>
        <p class="mt-0.5 truncate text-xs text-gris">{{ $product->partner->name }}</p>
        @if ($flash && $sale)
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-rouge-clair" title="Stock limité">
                <div class="h-full rounded-full bg-rouge" style="width: {{ max(8, min(100, round($sale->remaining() / max(1, $sale->stock) * 100))) }}%"></div>
            </div>
            <p class="mt-1 text-[11px] font-bold text-rouge">Plus que {{ $sale->remaining() }}</p>
        @endif
        <div class="mt-auto flex items-end justify-between gap-2 pt-2">
            <x-client.price :product="$product" class="flex-col !gap-0" />
            <button type="button" {{ $attributes->whereStartsWith('wire:click') }} class="grid size-9 shrink-0 place-items-center rounded-full bg-jaune text-encre" aria-label="Ajouter {{ $product->name }}">
                <x-client.icon name="plus" class="size-5" />
            </button>
        </div>
    </div>
</article>
