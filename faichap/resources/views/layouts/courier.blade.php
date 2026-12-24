<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' — ' : '' }}FaiChap Livreur</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#14142b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="vapid-key" content="{{ config('webpush.vapid.public_key') }}">
    <script src="/js/faichap-push.js" defer></script>
    <link rel="manifest" href="/livreur.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fond font-sans text-encre antialiased {{ auth()->check() ? 'pb-20' : '' }}">
    <header class="sticky top-0 z-30 bg-encre text-white">
        <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-3">
            <img src="/images/logo-blanc.png" alt="FaiChap" class="h-6 w-auto">
            <span class="rounded-md bg-jaune px-1.5 py-0.5 text-[11px] font-extrabold text-encre">LIVREUR</span>
            @auth
                @if (auth()->user()->courier)
                    <div class="ml-auto"><livewire:courier.availability-toggle /></div>
                @endif
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-2xl px-4 pt-4">
        {{ $slot }}
    </main>

    @auth
        @if (auth()->user()->courier)
            <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t border-ligne bg-white pb-[env(safe-area-inset-bottom)]">
                @foreach ([['livreur.tour', 'Mes courses', 'truck'], ['livreur.history', 'Historique & gains', 'list']] as [$route, $label, $icon])
                    <a href="{{ route($route) }}" wire:navigate @class(['flex flex-col items-center gap-0.5 py-2 text-[11px] font-bold', 'text-bleu' => request()->routeIs($route), 'text-gris' => ! request()->routeIs($route)])>
                        <x-client.icon :name="$icon" class="size-5" />{{ $label }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('livreur.logout') }}" class="contents">
                    @csrf
                    <button class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-bold text-gris"><x-client.icon name="user" class="size-5" />Déconnexion</button>
                </form>
            </nav>
        @endif
    @endauth

    <div x-data="{ toasts: [] }"
         x-on:toast.window="toasts.push({ id: Date.now(), text: $event.detail.text ?? $event.detail[0]?.text, error: $event.detail.error ?? false }); setTimeout(() => toasts.shift(), 3500)"
         class="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex flex-col items-center gap-2 px-4">
        <template x-for="t in toasts" :key="t.id">
            <div class="max-w-sm rounded-xl px-4 py-2.5 text-center text-sm font-bold text-white shadow-lg" :class="t.error ? 'bg-rouge' : 'bg-encre'" x-text="t.text"></div>
        </template>
    </div>
</body>
</html>
