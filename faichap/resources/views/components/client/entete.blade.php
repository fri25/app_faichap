@props(['titre', 'scene' => 'route', 'largeur' => 'max-w-6xl'])
{{-- En-tête des pages simples : le monde de FaiChap en image (rendu de la scène 3D), au ciel du moment. --}}
@php($moment = \App\Support\Sky::moment())
<section {{ $attributes->class(['entete ciel-'.$moment.' relative -mt-16 overflow-hidden pt-16']) }}>
    <div class="relative mx-auto h-full px-4 {{ $largeur }}">
        <span class="entete-astre" aria-hidden="true"></span>
        <img src="/images/entetes/{{ $scene }}-{{ $moment }}.webp" alt="" width="1320" height="360" class="entete-planete">
        <div class="relative max-w-[58%] pt-5 md:max-w-[50%] md:pt-10">
            <h1 class="titre-geant">{{ $titre }}</h1>
            @if ($slot->isNotEmpty())
                <div class="mt-2 text-sm font-bold text-pretty md:text-base">{{ $slot }}</div>
            @endif
        </div>
    </div>
</section>
