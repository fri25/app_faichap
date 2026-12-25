{{-- « La tournée » : planète 3D ; chaque arrêt est un restaurant et un plat du catalogue. --}}
<section data-tournee data-heure="{{ $moment }}" wire:ignore.self class="tournee ciel-{{ $moment }} relative -mt-16 overflow-hidden pt-16">
    <div class="tournee-affiche" aria-hidden="true"></div>
    <div wire:ignore data-etapes="{{ json_encode($stops) }}">
        <canvas aria-hidden="true" class="absolute inset-0 size-full"></canvas>
    </div>
    <span data-repere class="tournee-repere" aria-hidden="true"></span>

    <div class="pointer-events-none relative mx-auto flex h-full max-w-6xl flex-col px-4 pt-5 pb-5 md:pt-8 md:pb-7">
        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <h1 class="titre-geant">Moins d’attente,<br><em>plus de temps.</em></h1>
            <form class="pointer-events-auto flex w-full items-center gap-2 rounded-full bg-white p-1.5 pl-4 text-encre shadow-barre focus-within:ring-3 focus-within:ring-bleu md:mt-2 md:w-96"
                  x-data x-on:submit.prevent="(document.getElementById('resultats') ?? document.getElementById('restaurants')).scrollIntoView({ behavior: 'smooth' })">
                <x-client.icon name="search" class="size-5 text-bleu" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Un plat, un restaurant…" class="w-full min-w-0 bg-transparent outline-none" aria-label="Rechercher">
                <button class="btn-jaune shrink-0 rounded-full">J’ai faim</button>
            </form>
        </div>

        <div class="mt-auto" wire:ignore>
            @if ($stops)
                <div class="pointer-events-auto mx-auto flex max-w-md items-center gap-2">
                    <button type="button" data-precedent class="bouton-scene" aria-label="Restaurant précédent"><x-client.icon name="back" class="size-5" /></button>
                    <div data-fiche class="flex min-w-0 flex-1 items-center gap-2 rounded-3xl bg-white p-2 pl-4 text-encre shadow-barre">
                        <a data-lien href="{{ $stops[0]['url'] }}" wire:navigate class="min-w-0 flex-1 leading-tight">
                            <span class="flex items-center gap-1.5 text-xs font-bold">
                                <span data-toile class="rayures" style="--toile: {{ $stops[0]['toile'] }}" aria-hidden="true"></span>
                                <span data-nom class="truncate text-bleu">{{ $stops[0]['nom'] }}</span>
                            </span>
                            <span data-plat class="block truncate text-base font-extrabold">{{ $stops[0]['plat'] }}</span>
                            <span class="flex items-center gap-2 text-sm font-extrabold"><span data-prix class="shrink-0">{{ $stops[0]['prix'] }}</span><span data-type class="truncate text-xs font-bold text-gris">{{ $stops[0]['type'] }}</span><span data-ferme class="badge shrink-0 bg-encre text-white" @if ($stops[0]['commandable']) hidden @endif>Fermé</span></span>
                        </a>
                        <button type="button" data-ajouter class="btn-ajout !size-12 disabled:opacity-35" aria-label="Ajouter {{ $stops[0]['plat'] }} au panier" @disabled(! $stops[0]['commandable'])><x-client.icon name="plus" class="size-6" /></button>
                    </div>
                    <button type="button" data-suivant class="bouton-scene" aria-label="Restaurant suivant"><x-client.icon name="chevron" class="size-5" /></button>
                </div>
                <div class="tournee-outils pointer-events-auto mt-2 flex items-center justify-center gap-1 text-xs font-bold">
                    <button type="button" data-pause class="flex min-h-9 cursor-pointer items-center px-3"><x-client.icon name="pause" class="icone-pause size-4" /><x-client.icon name="play" class="icone-lecture size-4" /></button>
                    <span>Faites tourner la ville du doigt</span>
                    <button type="button" data-heure-suivante class="flex min-h-9 cursor-pointer items-center px-3" aria-label="Changer l’heure de la journée"><x-client.icon name="sun" class="size-4" /></button>
                </div>
            @endif
        </div>
    </div>
</section>