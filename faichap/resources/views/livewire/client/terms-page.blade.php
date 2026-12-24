<div class="mx-auto max-w-3xl px-4 pt-6">
    <div class="card">
        <h1 class="text-2xl font-extrabold">Conditions générales d’utilisation</h1>
        @if ($terms)
            <p class="mt-1 text-sm text-gris">Version {{ $terms->version }} — publiée le {{ $terms->published_at?->format('d/m/Y') }}</p>
            <div class="mt-4 text-sm leading-relaxed whitespace-pre-line">{{ $terms->content }}</div>
        @else
            <p class="mt-3 text-gris">Les conditions générales seront publiées prochainement.</p>
        @endif
    </div>
</div>
