@props(['titre'])
{{-- Carte du tableau de bord : même forme que les sections de Filament. --}}
<section {{ $attributes->class(['flex h-full flex-col rounded-3xl bg-white p-5 shadow-carte sm:p-6 dark:bg-gray-900']) }}>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="titre-carte text-gray-950 dark:text-white">{{ $titre }}</h2>
        {{ $actions ?? '' }}
    </div>
    {{ $slot }}
</section>
