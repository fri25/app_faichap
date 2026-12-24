@php($contact = \App\Support\ClientContext::contact())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' — FaiChap' : 'FaiChap — Repas livrés à Natitingou' }}</title>
    <meta name="description" content="{{ $description ?? 'Commandez dans un ou plusieurs restaurants de Natitingou : un seul paiement, une seule livraison.' }}">
    <meta name="theme-color" content="#2121a3">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    @stack('head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fond font-sans text-encre antialiased pb-20 md:pb-0">
    <header class="sticky top-0 z-30 bg-bleu text-white shadow-md">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
            <a href="{{ route('home') }}" wire:navigate class="shrink-0">
                <img src="/images/logo-blanc.png" alt="FaiChap" class="h-7 w-auto">
            </a>
            <nav class="ml-4 hidden gap-1 md:flex">
                <a href="{{ route('home') }}" wire:navigate class="rounded-lg px-3 py-1.5 text-sm font-bold hover:bg-white/10 {{ request()->routeIs('home') ? 'bg-white/15' : '' }}">Restaurants</a>
                <a href="{{ route('orders') }}" wire:navigate class="rounded-lg px-3 py-1.5 text-sm font-bold hover:bg-white/10 {{ request()->routeIs('orders') ? 'bg-white/15' : '' }}">Mes commandes</a>
            </nav>
            <div class="ml-auto flex items-center gap-2">
                <livewire:client.zone-picker />
                <a href="{{ auth()->check() ? route('account') : route('login') }}" wire:navigate class="hidden items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 text-sm font-bold hover:bg-white/20 md:flex">
                    <x-client.icon name="user" class="size-4" />
                    {{ auth()->check() ? \Illuminate\Support\Str::before(auth()->user()->name, ' ') : 'Connexion' }}
                </a>
                <livewire:client.cart-badge />
            </div>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="mt-12 border-t border-ligne bg-white">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 text-sm md:grid-cols-3">
            <div>
                <p class="text-lg font-extrabold italic text-bleu">FaiChap</p>
                <p class="mt-1 text-gris">Moins d’attente, plus de temps. Livraison de repas à Natitingou.</p>
            </div>
            <div>
                <p class="font-bold">Contact</p>
                <p class="mt-1 text-gris">
                    <a href="tel:{{ preg_replace('/\s/', '', $contact['phone']) }}" class="hover:text-bleu">{{ $contact['phone'] }}</a><br>
                    <a href="https://wa.me/{{ $contact['whatsapp'] }}" target="_blank" rel="noopener" class="hover:text-bleu">WhatsApp</a>
                </p>
            </div>
            <div>
                <p class="font-bold">Informations</p>
                <p class="mt-1 text-gris"><a href="{{ route('terms') }}" wire:navigate class="hover:text-bleu">Conditions générales</a></p>
            </div>
        </div>
    </footer>

    {{-- Navigation du bas (mobile) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-ligne bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
        @foreach ([['home', 'Accueil', 'home'], ['cart', 'Panier', 'cart'], ['orders', 'Commandes', 'list'], [auth()->check() ? 'account' : 'login', 'Compte', 'user']] as [$route, $label, $icon])
            <a href="{{ route($route) }}" wire:navigate @class(['flex flex-col items-center gap-0.5 py-2 text-[11px] font-bold', 'text-bleu' => request()->routeIs($route), 'text-gris' => ! request()->routeIs($route)])>
                <x-client.icon :name="$icon" class="size-5" />{{ $label }}
            </a>
        @endforeach
    </nav>

    <div x-data="{ toasts: [] }"
         x-on:toast.window="toasts.push({ id: Date.now(), text: $event.detail.text ?? $event.detail[0]?.text }); setTimeout(() => toasts.shift(), 2800)"
         class="pointer-events-none fixed inset-x-0 bottom-24 z-50 flex flex-col items-center gap-2 px-4 md:bottom-6">
        <template x-for="t in toasts" :key="t.id">
            <div class="rounded-xl bg-encre px-4 py-2.5 text-sm font-bold text-white shadow-lg" x-text="t.text"></div>
        </template>
    </div>
</body>
</html>
