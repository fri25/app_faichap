<label class="flex items-center gap-1 rounded-xl bg-white/10 px-2.5 py-2 text-sm font-bold">
    <x-client.icon name="pin" class="size-4" />
    <span class="sr-only">Quartier de livraison</span>
    <select wire:model.live="zoneId" class="max-w-28 cursor-pointer bg-transparent outline-none sm:max-w-none [&>option]:text-encre">
        @foreach ($zones as $zone)
            <option value="{{ $zone->id }}">{{ $zone->name }}</option>
        @endforeach
    </select>
</label>
