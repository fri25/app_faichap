@use('App\Support\Fcfa')
<x-filament-widgets::widget>
    <x-panneau.carte titre="Mes règlements">
        <div class="grid gap-6 md:grid-cols-2 md:gap-10">
            <div>
                <p class="text-sm font-bold text-gray-600 dark:text-gray-400">FaiChap vous doit</p>
                <p class="mt-1 text-4xl font-extrabold text-primary-600 tabular-nums dark:text-primary-400">{{ Fcfa::format($balance->due()) }}</p>
                <dl class="mt-4 space-y-2 border-t-2 border-dashed border-gray-200 pt-4 text-sm dark:border-white/10">
                    <div class="flex justify-between gap-4"><dt class="text-gray-600 dark:text-gray-400">Ventes livrées</dt><dd class="font-bold tabular-nums">{{ Fcfa::format($balance->delivered) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-600 dark:text-gray-400">Déjà réglé</dt><dd class="font-bold tabular-nums">{{ Fcfa::format($balance->paid) }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Une vente est comptée quand la commande est livrée.</p>
            </div>
            <div>
                <p class="text-sm font-bold text-gray-600 dark:text-gray-400">Derniers règlements reçus</p>
                <ul class="mt-2 divide-y divide-gray-200 dark:divide-white/10">
                    @forelse ($settlements as $settlement)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <span class="min-w-0">
                                <span class="block font-bold">{{ $settlement->paid_at->format('d/m/Y') }}</span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $settlement->method?->getLabel() }}{{ $settlement->reference ? ' · '.$settlement->reference : '' }}</span>
                            </span>
                            <span class="font-extrabold whitespace-nowrap text-success-700 tabular-nums dark:text-success-400">{{ Fcfa::format($settlement->amount) }}</span>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-gray-500 dark:text-gray-400">Aucun règlement enregistré pour l’instant.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </x-panneau.carte>
</x-filament-widgets::widget>
