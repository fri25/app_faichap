@props(['product', 'class' => '', 'large' => false])
@php
    // Listes : vignette légère (320 px) ; page produit : version moyenne (800 px). WebP dans les deux cas.
    $url = $product->getFirstMediaUrl('photo', $large ? 'webp' : 'thumb') ?: $product->getFirstMediaUrl('photo');
@endphp
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-jaune-clair '.$class]) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $product->name }}" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
    @else
        {{-- Pas encore de photo : assiette stylisée (même visuel que les cartes de partage). --}}
        <svg class="absolute inset-0 size-full" viewBox="0 0 100 100" aria-hidden="true">
            <circle cx="50" cy="50" r="32" fill="#e6e1f5" />
            <circle cx="50" cy="50" r="23.5" fill="#ffffff" />
            <circle cx="50" cy="50" r="21" fill="none" stroke="#e6e1f5" stroke-width="0.7" />
        </svg>
    @endif
</div>
