@props(['product', 'class' => '', 'large' => false, 'legende' => true])
@php
    // Listes : vignette légère (320 px) ; page produit : version moyenne (800 px). WebP dans les deux cas.
    $url = $product->getFirstMediaUrl('photo', $large ? 'webp' : 'thumb') ?: $product->getFirstMediaUrl('photo');
    // Pas encore de photo du restaurant : photo d'illustration du même plat, si elle existe.
    $illustration = $url ? null : \App\Support\DishPhoto::forProduct($product, $large);
@endphp
<div data-visuel {{ $attributes->merge(['class' => 'relative overflow-hidden bg-gradient-to-br from-bleu-clair to-jaune-clair '.$class]) }}>
    @if ($url || $illustration)
        <img src="{{ $url ?: $illustration }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
        @if ($illustration && $large && $legende)
            <span class="absolute right-3 bottom-3 rounded-lg bg-encre/75 px-2.5 py-1 text-xs font-bold text-white">Photo d’illustration</span>
        @endif
    @else
        {{-- Ni photo ni illustration : pictogramme de la catégorie. --}}
        <span class="dish-icon absolute inset-0 grid place-items-center" aria-hidden="true"><span>{{ $product->cuisineCategory?->icon ?: '🍽️' }}</span></span>
    @endif
</div>
