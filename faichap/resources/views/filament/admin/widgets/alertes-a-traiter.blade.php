<x-filament-widgets::widget wire:poll.30s>
    <x-panneau.carte titre="À traiter">
        <ul class="-mx-2 space-y-1">
            @forelse ($alerts as $alert)
                <li>
                    <a href="{{ $alert['url'] }}" class="flex items-center gap-3 rounded-2xl px-2 py-2 outline-none hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-primary-600 dark:hover:bg-white/5">
                        <span @class(['grid size-10 shrink-0 place-items-center rounded-full', 'bg-rouge text-white' => $alert['urgent'], 'bg-jaune text-encre' => ! $alert['urgent']])>
                            <x-filament::icon :icon="$alert['urgent'] ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-clock'" class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold">{{ $alert['title'] }}</span>
                            <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ $alert['text'] }}</span>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="size-5 shrink-0 text-gray-400" />
                    </a>
                </li>
            @empty
                <li class="flex items-center gap-3 px-2 py-2">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-vert text-white"><x-filament::icon icon="heroicon-o-check" class="size-5" /></span>
                    <span class="font-bold">Rien à traiter, tout roule.</span>
                </li>
            @endforelse
        </ul>
        @if ($more)
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Et {{ $more }} autre{{ $more > 1 ? 's' : '' }}.</p>
        @endif
    </x-panneau.carte>
</x-filament-widgets::widget>
