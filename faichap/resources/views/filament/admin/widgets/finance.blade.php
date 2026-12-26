<x-filament-widgets::widget>
    <x-panneau.carte titre="L’argent">
        <x-slot:actions>
            <div class="flex gap-1 rounded-full bg-gray-100 p-1 dark:bg-white/5" role="group" aria-label="Période">
                @foreach ($periods as $key => $label)
                    <button type="button" wire:click="show('{{ $key }}')" aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                            @class(['cursor-pointer rounded-full px-3.5 py-1.5 text-sm font-bold outline-none focus-visible:ring-2 focus-visible:ring-primary-600', 'bg-primary-600 text-white' => $period === $key, 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white' => $period !== $key])>{{ $label }}</button>
                @endforeach
            </div>
        </x-slot:actions>
        <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-4" wire:loading.class="opacity-50">
            @foreach ([
                ['Chiffre d’affaires', 'turnover', 'Total payé par les clients, livraisons comprises'],
                ['Encaissé', 'collected', 'Paiements reçus, moins les remboursements'],
                ['Livraisons', 'delivery', 'Frais de livraison et courses manuelles'],
                ['Marge sur les plats', 'margin', 'Prix public moins prix partenaire'],
            ] as [$label, $key, $note])
                <div>
                    <p class="text-sm font-bold text-gray-600 dark:text-gray-400">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-extrabold text-gray-950 tabular-nums sm:text-3xl dark:text-white">{{ $figures[$key] }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $note }}</p>
                </div>
            @endforeach
        </div>
        <dl class="mt-6 grid gap-x-8 gap-y-2 border-t-2 border-dashed border-gray-200 pt-5 sm:grid-cols-2 dark:border-white/10">
            <div class="flex items-baseline justify-between gap-4"><dt class="text-sm font-bold">Reste à verser aux partenaires</dt><dd class="text-lg font-extrabold tabular-nums">{{ $figures['partners'] }}</dd></div>
            <div class="flex items-baseline justify-between gap-4"><dt class="text-sm font-bold">Reste à verser aux livreurs</dt><dd class="text-lg font-extrabold tabular-nums">{{ $figures['couriers'] }}</dd></div>
        </dl>
    </x-panneau.carte>
</x-filament-widgets::widget>
