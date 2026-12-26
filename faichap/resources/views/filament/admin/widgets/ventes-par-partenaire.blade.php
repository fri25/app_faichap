@use('App\Support\Fcfa')
<x-filament-widgets::widget>
    <x-panneau.carte titre="Ventes par partenaire">
        <x-slot:actions><span class="text-sm text-gray-500 dark:text-gray-400">30 derniers jours</span></x-slot:actions>
        <ol class="space-y-4">
            @forelse ($rows as $row)
                <li>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="flex min-w-0 items-center gap-2 font-bold"><span class="rayures" style="--toile: {{ $row->partner->type->awning() }}"></span><span class="truncate">{{ $row->partner->name }}</span></span>
                        <span class="whitespace-nowrap"><b class="tabular-nums">{{ Fcfa::format($row->sales) }}</b> <span class="text-gray-500 dark:text-gray-400">· {{ $row->orders_count }} commande{{ $row->orders_count > 1 ? 's' : '' }}</span></span>
                    </div>
                    <div class="mt-1.5 h-2.5" aria-hidden="true"><div class="h-full rounded-e bg-primary-600 dark:bg-primary-400" style="width: {{ max(1, round($row->sales / $max * 100, 1)) }}%"></div></div>
                </li>
            @empty
                <li class="text-sm text-gray-500 dark:text-gray-400">Aucune vente sur cette période.</li>
            @endforelse
        </ol>
    </x-panneau.carte>
</x-filament-widgets::widget>
