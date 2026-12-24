<div class="mx-auto max-w-3xl px-4 pt-6">
    <h1 class="mb-4 text-2xl font-extrabold">Mes commandes</h1>
    @forelse ($orders as $order)
        <div class="card mb-3" wire:key="o-{{ $order->id }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-extrabold">{{ $order->reference }} <span class="text-xs font-normal text-gris">{{ $order->created_at->format('d/m H:i') }}</span></p>
                    <p class="text-sm text-gris">{{ $order->subOrders->pluck('partner.name')->join(', ') }}</p>
                </div>
                <span class="badge bg-jaune-clair text-encre">{{ $order->status->getLabel() }}</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <b>{{ number_format($order->total, 0, ',', ' ') }} FCFA</b>
                <div class="flex gap-2">
                    <button wire:click="reorder({{ $order->id }})" class="btn-ghost px-3 text-xs">Recommander</button>
                    @if ($order->trackingLink)
                        <a href="{{ route('suivi', $order->trackingLink->token) }}" wire:navigate class="btn-primary px-3 text-xs">Suivre</a>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="card py-10 text-center">
            <p class="font-bold">Aucune commande pour l’instant.</p>
            @guest <p class="mt-1 text-sm text-gris">Déjà commandé avec un autre appareil ? <a href="{{ route('login') }}" wire:navigate class="font-bold text-bleu">Connectez-vous</a>.</p> @endguest
            <a href="{{ route('home') }}" wire:navigate class="btn-jaune mt-4">Commander</a>
        </div>
    @endforelse
</div>
