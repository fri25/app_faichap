{{-- Scène 3D du suivi : la moto avance à chaque étape validée (ce n'est pas une position GPS). --}}
<section data-suivi data-heure="{{ $moment }}" wire:ignore.self class="tournee tournee-suivi ciel-{{ $moment }} relative -mt-16 overflow-hidden pt-16">
    <div class="tournee-affiche" aria-hidden="true"></div>
    <span data-scene="{{ json_encode($scene['scene']) }}" hidden></span>
    <div wire:ignore><canvas aria-hidden="true" class="absolute inset-0 size-full"></canvas></div>
    <span data-repere class="tournee-repere" aria-hidden="true"></span>

    <div class="pointer-events-none relative mx-auto flex h-full max-w-6xl flex-col px-4 pt-4 pb-9 md:pt-8 md:pb-11">
        <div class="flex items-start justify-between gap-4">
            <div aria-live="polite">
                <p class="text-sm font-bold">{{ $order ? 'Commande' : 'Course' }} {{ ($order ?? $delivery)->reference }}</p>
                <h1 class="titre-geant mt-1">{{ $scene['titre'] }}</h1>
                <p class="mt-2 max-w-sm font-bold text-pretty">{{ $scene['texte'] }}</p>
            </div>
            @if ($eta)
                <p class="shrink-0 rounded-3xl bg-white px-4 py-2 text-center leading-none text-encre shadow-barre">
                    <span class="block text-[11px] font-bold text-gris">Environ</span>
                    <span class="mt-1 block text-2xl font-extrabold italic">{{ $eta }}</span>
                    <span class="block text-[11px] font-bold text-gris">min</span>
                </p>
            @endif
        </div>
        <div class="tournee-outils pointer-events-auto mt-auto flex items-center justify-center text-xs font-bold" wire:ignore>
            <button type="button" data-pause class="flex min-h-9 cursor-pointer items-center px-3"><x-client.icon name="pause" class="icone-pause size-4" /><x-client.icon name="play" class="icone-lecture size-4" /></button>
            <span>La moto avance à chaque étape validée</span>
        </div>
    </div>
</section>