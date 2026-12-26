@php($courier = auth()->user()?->courier)
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' — ' : '' }}FaiChap Livreur</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#17177a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="vapid-key" content="{{ config('webpush.vapid.public_key') }}">
    <script src="/js/faichap-push.js" defer></script>
    <link rel="manifest" href="/livreur.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="espace-client min-h-screen bg-fond font-sans text-encre antialiased {{ $courier ? 'pb-28' : 'pb-8' }}">
    <header class="sticky top-0 z-30 px-2 pt-2 text-white sm:px-4">
        <div class="mx-auto flex max-w-2xl items-center gap-2 rounded-full border border-white/15 bg-bleu-fonce/90 py-1.5 pr-1.5 pl-4 shadow-barre backdrop-blur-md">
            <img src="/images/logo-blanc.png" alt="FaiChap" class="h-6 w-auto">
            <span class="hidden rounded-full bg-jaune px-2 py-0.5 text-[11px] font-extrabold text-encre min-[370px]:inline">Livreur</span>
            <div class="ml-auto flex min-h-11 items-center">
                @if ($courier)
                    <livewire:courier.availability-toggle />
                @endif
            </div>
        </div>
    </header>

    <main class="overflow-x-clip">
        {{ $slot }}
    </main>

    @if ($courier)
        <nav class="fixed inset-x-0 bottom-0 z-30 rounded-t-2xl border-t border-ligne bg-white pb-[env(safe-area-inset-bottom)] shadow-nav">
            <div class="mx-auto grid max-w-2xl grid-cols-2">
                @foreach ([['livreur.tour', 'Mes courses', 'truck'], ['livreur.history', 'Mes gains', 'list']] as [$route, $label, $icon])
                    <a href="{{ route($route) }}" wire:navigate @class(['relative flex flex-col items-center gap-0.5 py-2.5 text-xs font-bold', 'text-bleu before:absolute before:top-0 before:h-[3px] before:w-9 before:rounded-b before:bg-jaune' => request()->routeIs($route), 'text-gris' => ! request()->routeIs($route)])>
                        <x-client.icon :name="$icon" class="size-6" />{{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    <div x-data="{ toasts: [] }"
         x-on:toast.window="toasts.push({ id: Date.now(), text: $event.detail.text ?? $event.detail[0]?.text, error: $event.detail.error ?? false }); setTimeout(() => toasts.shift(), 3500)"
         class="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex flex-col items-center gap-2 px-4" role="status">
        <template x-for="t in toasts" :key="t.id">
            <div class="max-w-sm rounded-2xl px-5 py-3 text-center text-sm font-bold text-white shadow-lg" :class="t.error ? 'bg-rouge' : 'bg-encre'" x-text="t.text"></div>
        </template>
    </div>
</body>
</html>
