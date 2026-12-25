<div class="min-w-0">
    @if ($variant === 'accueil')
        <label class="flex items-center gap-1.5 rounded-2xl bg-fond px-3 py-3 font-bold">
            <x-client.icon name="pin" class="size-4 text-bleu" />
            <span class="sr-only">Livraison à</span>
            <select wire:model.live="zoneId" class="w-full min-w-0 cursor-pointer bg-transparent text-ellipsis outline-none">
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                @endforeach
            </select>
        </label>
    @else
        <label class="flex items-center gap-1 rounded-full bg-white/15 px-3 py-2 text-sm font-bold">
            <x-client.icon name="pin" class="size-4" />
            <span class="sr-only">Quartier de livraison</span>
            <select wire:model.live="zoneId" class="min-w-0 max-w-28 cursor-pointer text-ellipsis bg-transparent outline-none sm:max-w-none [&>option]:text-encre">
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                @endforeach
            </select>
        </label>
    @endif
</div>
