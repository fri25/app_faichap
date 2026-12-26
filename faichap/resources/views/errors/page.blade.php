{{--
    Page d'erreur commune : le monde de FaiChap, une phrase claire, une seule action.
    Ni base de données ni session ici : cette page doit s'afficher même quand le reste est en panne.
--}}
@php
    $moment = \App\Support\Sky::moment();
    // On ramène chacun dans son espace, sauf si c'est cet espace qui lui est fermé.
    $refused = isset($exception) && $exception->getStatusCode() === 403;
    [$home, $homeLabel] = match (true) {
        request()->is('admin/*', 'partenaire/*') => ['/'.request()->segment(1), 'Retour au tableau de bord'],
        ! $refused && request()->is('livreur', 'livreur/*') => ['/livreur', 'Retour à mes courses'],
        $refused => ['/', 'Retour à l’accueil'],
        default => ['/', 'Voir les restaurants'],
    };
    $referer = (string) request()->headers->get('referer');
    $retry = match (true) {
        request()->isMethod('GET') => request()->fullUrl(),
        str_starts_with($referer, request()->getSchemeAndHttpHost().'/') => $referer,
        default => $home,
    };
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#17177a">
    <title>@yield('title') — FaiChap</title>
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans antialiased">
    <div class="ciel-{{ $moment }} relative isolate flex min-h-svh flex-col items-center overflow-hidden px-6 pt-8 text-center" style="color: var(--texte)">
        <div class="decor-planete" aria-hidden="true">
            <span class="entete-astre"></span>
            <img src="/images/entetes/@yield('scene', 'route')-{{ $moment }}.webp" alt="" width="1320" height="360" class="entete-planete">
        </div>
        <a href="{{ $home }}" class="rounded-full bg-bleu-fonce px-5 py-3 shadow-barre"><img src="/images/logo-blanc.png" alt="FaiChap" width="123" height="28" class="h-7 w-auto"></a>
        <main class="mt-[12svh] max-w-lg">
            <h1 class="titre-geant text-balance">@yield('title')</h1>
            <p class="mt-4 text-lg font-bold text-pretty">@yield('message')</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                @hasSection('retry')
                    <a href="{{ $retry }}" class="btn-primary min-h-12 rounded-full px-7 text-base ring-2 ring-white/30">Réessayer</a>
                @else
                    <a href="{{ $home }}" class="btn-primary min-h-12 rounded-full px-7 text-base ring-2 ring-white/30">{{ $homeLabel }}</a>
                @endif
            </div>
        </main>
    </div>
</body>
</html>
