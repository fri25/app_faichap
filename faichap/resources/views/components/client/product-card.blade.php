@props(['product', 'showPartner' => false])
@php($orderable = $product->isOrderable())
<article data-incline class="incline flex h-full gap-3 rounded-3xl bg-white p-3 text-encre shadow-carte {{ $orderable ? '' : 'opacity-60' }}">
    <div class="relative shrink-0">
        <x-client.product-image :product="$product" class="size-24 rounded-xl" />
        <x-client.discount :product="$product" class="absolute -top-1.5 -left-1.5" />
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
                <button type="button" x-on:click.stop {{ $attributes->whereStartsWith('wire:click') }} class="btn-ajout" aria-label="Ajouter {{ $product->name }}">
                    <x-client.icon name="plus" class="size-5" />
                </button>
            @else
                <span class="badge bg-fond text-gris">{{ $product->status->value === 'disponible' ? 'Fermé' : 'Indisponible' }}</span>
            @endif
        </div>
    </div>
</article>
