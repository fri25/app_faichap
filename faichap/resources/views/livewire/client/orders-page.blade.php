<div>
    <x-client.entete titre="Mes commandes" scene="route" largeur="max-w-3xl" />

    <div class="relative mx-auto -mt-6 max-w-3xl px-4">
        @forelse ($orders as $order)
            @php($done = in_array($order->status->value, ['terminee', 'annulee']))
            <div class="card mb-4 rounded-3xl" wire:key="o-{{ $order->id }}">
                <h2 class="titre-carte">{{ $order->subOrders->pluck('partner.name')->join(', ', ' et ') }}</h2>
                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                    <p class="text-xs font-bold text-gris">{{ $order->reference }} · {{ $order->created_at->format('d/m à H:i') }}</p>
                    <span @class(['badge shrink-0', 'bg-vert-clair text-vert' => $order->status->value === 'terminee', 'bg-rouge-clair text-rouge' => $order->status->value === 'annulee', 'bg-jaune-clair text-encre' => ! $done])>{{ $order->status->getLabel() }}</span>
                </div>
                @unless ($done)
                    <x-client.trajet :order="$order" />
                @endunless
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <b class="text-lg font-extrabold tabular-nums">{{ number_format($order->total, 0, ',', ' ') }} FCFA</b>
                    <div class="flex gap-2">
                        <button type="button" wire:click="reorder({{ $order->id }})" class="btn-ghost rounded-full">Recommander</button>
                        @if ($order->trackingLink)
                            <a href="{{ route('suivi', $order->trackingLink->token) }}" wire:navigate @class(['rounded-full', 'btn-ghost' => $done, 'btn-primary' => ! $done])>{{ $done ? 'Voir' : 'Suivre' }}</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card rounded-3xl py-10 text-center">
                <p class="titre-carte">Aucune commande pour l’instant</p>
                @guest <p class="mt-2 text-sm text-gris">Déjà commandé avec un autre appareil ? <a href="{{ route('login') }}" wire:navigate class="font-bold text-bleu">Connectez-vous</a>.</p> @endguest
                <a href="{{ route('home') }}" wire:navigate class="btn-jaune mt-4 rounded-full px-6 py-3">Commander</a>
            </div>
        @endforelse
    </div>
</div>
