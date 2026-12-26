@php($moment = \App\Support\Sky::moment())
<div class="decor-planete ciel-{{ $moment }}" aria-hidden="true">
    <span class="entete-astre"></span>
    <img src="/images/entetes/{{ filament()->getCurrentPanel()?->getId() === 'partenaire' ? 'equipe' : 'route' }}-{{ $moment }}.webp" alt="" width="1320" height="360" class="entete-planete">
</div>
