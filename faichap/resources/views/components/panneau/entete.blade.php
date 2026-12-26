@props(['titre', 'scene' => 'route'])
{{-- Bandeau d'accueil des espaces restaurant et admin : le monde de FaiChap, au ciel du moment. --}}
@php($moment = \App\Support\Sky::moment())
<section {{ $attributes->class(['panneau-entete ciel-'.$moment]) }}>
    <span class="entete-astre" aria-hidden="true"></span>
    <img src="/images/entetes/{{ $scene }}-{{ $moment }}.webp" alt="" width="1320" height="360" class="entete-planete">
    <div class="relative max-w-[62%] md:max-w-[52%]">
        <h1 class="titre-section">{{ $titre }}</h1>
        @if ($slot->isNotEmpty())
            <div class="mt-2 text-sm font-bold text-pretty">{{ $slot }}</div>
        @endif
    </div>
</section>
