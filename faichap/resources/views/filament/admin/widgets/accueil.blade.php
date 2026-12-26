<x-filament-widgets::widget wire:poll.30s>
    <x-panneau.entete :titre="'Bonjour '.$name" scene="route">{{ $date }}</x-panneau.entete>

    @if ($orders || $couriers)
        <div class="relative -mt-6 grid grid-cols-2 gap-3 px-3 sm:gap-4 sm:px-6 lg:grid-cols-4">
            @if ($orders)
                <x-panneau.chiffre label="En attente" :valeur="$orders['waiting']" :alerte="$orders['waiting'] > 0" :href="$orders['waitingUrl']" note="Le restaurant doit répondre" />
                <x-panneau.chiffre label="En préparation" :valeur="$orders['kitchen']" :href="$orders['kitchenUrl']" />
                <x-panneau.chiffre label="En livraison" :valeur="$orders['road']" :href="$orders['roadUrl']" />
                <x-panneau.chiffre label="Commandes du jour" :valeur="$orders['today']" :href="$orders['todayUrl']"
                                   :note="$orders['done'].' livrée'.($orders['done'] > 1 ? 's' : '').', '.$orders['cancelled'].' annulée'.($orders['cancelled'] > 1 ? 's' : '')" />
            @endif
        </div>
        <p class="mt-4 flex flex-wrap gap-x-6 gap-y-2 px-4 text-sm font-bold sm:px-7">
            @if ($couriers)
                <a href="{{ $couriers['url'] }}" class="flex items-center gap-2 hover:underline">
                    <span @class(['size-2.5 rounded-full', 'bg-vert' => $couriers['available'], 'bg-rouge' => ! $couriers['available']])></span>
                    {{ $couriers['available'] }} livreur{{ $couriers['available'] > 1 ? 's' : '' }} en service sur {{ $couriers['total'] }}
                </a>
            @endif
            @if ($orders)
                <span class="flex items-center gap-2">
                    <span @class(['size-2.5 rounded-full', 'bg-vert' => $orders['open'], 'bg-rouge' => ! $orders['open']])></span>
                    {{ $orders['open'] }} partenaire{{ $orders['open'] > 1 ? 's' : '' }} ouvert{{ $orders['open'] > 1 ? 's' : '' }} sur {{ $orders['partners'] }}
                </span>
            @endif
        </p>
    @endif
</x-filament-widgets::widget>
