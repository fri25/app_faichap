@props(['partner'])
@php($logo = $partner->getFirstMediaUrl('logo', 'logo') ?: $partner->getFirstMediaUrl('logo'))
<div {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center overflow-hidden rounded-2xl border-2 border-white bg-white shadow-md']) }}>
    @if ($logo)
        <img src="{{ $logo }}" alt="Logo {{ $partner->name }}" loading="lazy" class="size-full object-cover">
    @else
        <span class="text-lg font-extrabold text-bleu">{{ mb_strtoupper(mb_substr($partner->name, 0, 2)) }}</span>
    @endif
</div>
