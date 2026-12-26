@php($fcfa = fn ($n) => number_format($n, 0, ',', ' ').' F')
<div>
    <x-client.entete titre="Mes gains" scene="maison" largeur="max-w-2xl" class="entete-basse" />

    <div class="relative mx-auto -mt-8 max-w-2xl px-4">
        <div class="card rounded-3xl p-5">
            <p class="text-sm font-bold text-gris">Reste à vous verser</p>
            <p class="text-4xl font-extrabold tracking-tight text-bleu tabular-nums">{{ $fcfa($due) }}</p>
            <dl class="mt-4 grid grid-cols-2 gap-3 border-t-2 border-dashed border-ligne pt-4">
                <div>
                    <dt class="text-xs font-bold text-gris">Aujourd’hui</dt>
                    <dd class="text-xl font-extrabold tabular-nums">{{ $fcfa($today) }}</dd>
                    <dd class="text-xs text-gris">{{ $deliveredToday }} course{{ $deliveredToday > 1 ? 's' : '' }} livrée{{ $deliveredToday > 1 ? 's' : '' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold text-gris">Ce mois-ci</dt>
                    <dd class="text-xl font-extrabold tabular-nums">{{ $fcfa($month) }}</dd>
                </div>
            </dl>
            <p class="mt-4 rounded-2xl bg-jaune-clair px-3 py-2 text-xs font-bold">Vous gagnez {{ $rule['type'] === 'fixed' ? $fcfa($rule['value']).' par course' : $rule['value'].' % des frais de livraison' }}.</p>
        </div>

        <h2 class="titre-section mt-8 mb-3">Courses livrées</h2>
        <ul class="space-y-2.5">
            @forelse ($deliveries as $d)
                <li class="card flex items-center gap-3 px-4 py-3" wire:key="h-{{ $d->id }}">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-vert-clair text-vert"><x-client.icon name="check" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ $d->customer_name }}</p>
                        <p class="text-xs text-gris">{{ $d->delivered_at?->translatedFormat('j M à H:i') }} · {{ $d->reference }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-extrabold tabular-nums">{{ $d->earning ? $fcfa($d->earning->amount) : '—' }}</p>
                        @if ($d->earning)
                            <span @class(['badge', 'bg-vert-clair text-vert' => $d->earning->status->value === 'paye', 'bg-jaune-clair text-encre' => $d->earning->status->value !== 'paye'])>{{ $d->earning->status->getLabel() }}</span>
                        @endif
                    </div>
                </li>
            @empty
                <li class="card p-6 text-center text-sm text-gris">Aucune course livrée pour l’instant.</li>
            @endforelse
        </ul>
        <div class="mt-3">{{ $deliveries->links() }}</div>

        {{-- Loin du pouce : une déconnexion par erreur ferait manquer des courses. --}}
        <form method="POST" action="{{ route('livreur.logout') }}" class="mt-10 text-center" onsubmit="return confirm('Vous déconnecter ? Vous ne recevrez plus les nouvelles courses sur ce téléphone.')">
            @csrf
            <button class="min-h-11 cursor-pointer px-4 text-sm font-bold text-gris underline underline-offset-4">Me déconnecter</button>
        </form>
    </div>
</div>
