<div>
    <x-client.entete titre="Conditions générales" scene="route" largeur="max-w-3xl" />
    <div class="relative mx-auto -mt-6 max-w-3xl px-4">
    <div class="card rounded-3xl p-5 md:p-8">
        <h2 class="titre-carte">Conditions générales d’utilisation</h2>
        @if ($terms)
            <p class="mt-1 text-sm text-gris">Version {{ $terms->version }} — publiée le {{ $terms->published_at?->format('d/m/Y') }}</p>
            <div class="mt-4 max-w-prose leading-relaxed whitespace-pre-line">{{ $terms->content }}</div>
        @else
            <p class="mt-3 text-gris">Les conditions générales seront publiées prochainement.</p>
        @endif
    </div>
    </div>
</div>
