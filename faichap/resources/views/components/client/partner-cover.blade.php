@props(['partner'])
@php($cover = $partner->getFirstMediaUrl('cover', 'webp') ?: $partner->getFirstMediaUrl('cover'))
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-gradient-to-br from-bleu to-bleu-fonce']) }}>
    @if ($cover)
        <img src="{{ $cover }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
    @else
        <span class="absolute -right-4 -bottom-6 text-8xl font-extrabold italic text-white/10">{{ mb_substr($partner->name, 0, 2) }}</span>
    @endif
</div>
