<a href="{{ route('cart') }}" wire:navigate class="relative flex items-center gap-1.5 rounded-xl bg-jaune px-3 py-2 text-sm font-extrabold text-encre">
    <x-client.icon name="cart" class="size-4" />
    <span class="hidden sm:inline">Panier</span>
    @if ($count)
        <span class="grid min-w-5 place-items-center rounded-full bg-rouge px-1 text-[11px] text-white">{{ $count }}</span>
    @endif
</a>
