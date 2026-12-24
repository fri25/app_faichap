@props(['product', 'showPartner' => false])
@php($orderable = $product->isOrderable())
<article class="flex gap-3 rounded-2xl border border-ligne bg-white p-3 {{ $orderable ? '' : 'opacity-60' }}">
    <div class="relative shrink-0">
        <x-client.product-image :product="$product" class="size-20 rounded-xl" />
        @if ($product->discountPercent())
            <span @class(['badge absolute -top-1.5 -left-1.5 px-1.5 text-[11px] text-white', 'bg-rouge' => $product->isOnFlashSale(), 'bg-encre' => ! $product->isOnFlashSale()])>−{{ $product->discountPercent() }} %</span>
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col">
        <h3 class="text-sm leading-tight font-extrabold">{{ $product->name }}</h3>
        @if ($showPartner)
            <a href="{{ route('partner', $product->partner) }}" wire:navigate class="text-xs font-bold text-bleu">{{ $product->partner->name }}</a>
        @endif
        @if ($product->description)
            <p class="mt-0.5 line-clamp-2 text-xs text-gris">{{ $product->description }}</p>
        @endif
        <div class="mt-auto flex items-center justify-between pt-2">
            <x-client.price :product="$product" />
            @if ($orderable)
                <button type="button" x-on:click.stop {{ $attributes->whereStartsWith('wire:click') }} class="grid size-9 place-items-center rounded-full bg-jaune text-encre" aria-label="Ajouter {{ $product->name }}">
                    <x-client.icon name="plus" class="size-5" />
                </button>
            @else
                <span class="badge bg-fond text-gris">{{ $product->status->value === 'disponible' ? 'Fermé' : 'Indisponible' }}</span>
            @endif
        </div>
    </div>
</article>
