<x-filament-widgets::widget wire:poll.20s>
    <x-panneau.entete :titre="$partner?->name ?? 'Espace partenaire'" scene="equipe">
        <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-encre">
            <span @class(['size-2.5 rounded-full', 'bg-vert' => $open, 'bg-rouge' => ! $open])></span>
            {{ $open ? 'Ouvert' : 'Fermé' }}
        </span>
        @if ($hours)
            <p class="mt-2">Aujourd’hui : {{ $hours }}</p>
        @endif
    </x-panneau.entete>

    <div class="relative -mt-6 grid grid-cols-2 gap-3 px-3 sm:gap-4 sm:px-6 lg:grid-cols-4">
        <x-panneau.chiffre label="À accepter" :valeur="$awaiting" :alerte="$awaiting > 0" :href="$ordersUrl" :note="$awaiting > 0 ? 'Le client attend votre réponse' : 'Rien en attente'" />
        <x-panneau.chiffre label="En cuisine" :valeur="$inKitchen" :href="$ordersUrl" :note="$ready > 0 ? $ready.' prête'.($ready > 1 ? 's' : '').', livreur attendu' : null" />
        <x-panneau.chiffre label="Reçues aujourd’hui" :valeur="$received" />
        <x-panneau.chiffre label="Ventes du jour" :valeur="$sales" note="À votre prix partenaire" />
    </div>
</x-filament-widgets::widget>
