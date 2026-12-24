@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div>
    <h1 class="mb-3 text-xl font-extrabold">Historique & gains</h1>
    <div class="grid grid-cols-2 gap-3">
        <div class="card"><p class="label">Aujourd’hui</p><p class="text-xl font-extrabold">{{ $fcfa($today) }}</p><p class="text-xs text-gris">{{ $deliveredToday }} course(s) livrée(s)</p></div>
        <div class="card"><p class="label">Ce mois-ci</p><p class="text-xl font-extrabold">{{ $fcfa($month) }}</p></div>
        <div class="card col-span-2 border-jaune bg-jaune-clair">
            <p class="label">Reste à vous verser</p><p class="text-2xl font-extrabold">{{ $fcfa($due) }}</p>
            <p class="text-xs">Règle actuelle : {{ $rule['type'] === 'fixed' ? $fcfa($rule['value']).' par course' : $rule['value'].' % des frais de livraison' }}.</p>
        </div>
    </div>

    <h2 class="mt-5 mb-2 font-extrabold">Courses livrées</h2>
    <div class="card divide-y divide-ligne p-0">
        @forelse ($deliveries as $d)
            <div class="flex items-center justify-between px-4 py-3" wire:key="h-{{ $d->id }}">
                <div>
                    <p class="text-sm font-bold">{{ $d->reference }}</p>
                    <p class="text-xs text-gris">{{ $d->delivered_at?->format('d/m H:i') }} · {{ $d->customer_name }}</p>
                </div>
                <div class="text-right">
                    <p class="font-extrabold">{{ $d->earning ? $fcfa($d->earning->amount) : '—' }}</p>
                    @if ($d->earning)
                        <span @class(['badge', 'bg-vert-clair text-vert' => $d->earning->status->value === 'paye', 'bg-jaune-clair text-encre' => $d->earning->status->value !== 'paye'])>{{ $d->earning->status->getLabel() }}</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-6 text-center text-sm text-gris">Aucune course livrée pour l’instant.</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $deliveries->links() }}</div>
</div>
