@props(['partner'])
@php
    $cover = $partner->getFirstMediaUrl('cover', 'webp') ?: $partner->getFirstMediaUrl('cover');
    // Pas de couverture : illustration d'un de ses plats, si la page a chargé son menu.
    if (! $cover && $partner->relationLoaded('products')) {
        $cover = $partner->products->map(fn ($p) => \App\Support\DishPhoto::forProduct($p, true))->filter()->first();
    }
@endphp
{{-- Sans photo : la teinte claire du type, pour ne pas brouiller la couleur du stand. --}}
<div {{ $attributes->merge(['class' => 'relative overflow-hidden']) }} style="color: {{ $partner->type->awning() }}; background: color-mix(in srgb, currentColor 16%, #fff)">
    @if ($cover)
        <img src="{{ $cover }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
    @else
        <span class="absolute -right-4 -bottom-6 text-8xl font-extrabold italic opacity-30">{{ mb_substr($partner->name, 0, 2) }}</span>
    @endif
</div>
