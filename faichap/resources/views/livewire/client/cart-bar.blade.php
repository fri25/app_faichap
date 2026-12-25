<div>
    @if ($count)
        {{-- Réserve la place de la barre en bas de page. --}}
        <div class="h-20" aria-hidden="true"></div>
        <a href="{{ route('cart') }}" wire:navigate
           class="cart-bar fixed inset-x-3 z-20 flex items-center gap-3 rounded-2xl bg-bleu px-3.5 py-3 text-white shadow-barre md:right-6 md:left-auto md:w-90">
            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-jaune text-sm font-extrabold text-encre compteur" wire:key="nb-{{ $count }}">{{ $count }}</span>
            <span class="flex-1 font-extrabold">Voir mon panier</span>
            <span class="font-extrabold">{{ number_format($total, 0, ',', ' ') }} F</span>
            <x-client.icon name="chevron" class="size-4" />
        </a>
    @endif
</div>
