@props(['order'])
{{-- Avancement d'une commande en cours : la moto avance sur la route, étape par étape. --}}
@php
    $etapes = [\App\Enums\OrderStatus::EnAttente, \App\Enums\OrderStatus::Confirmee, \App\Enums\OrderStatus::EnPreparation, \App\Enums\OrderStatus::LivreurAffecte, \App\Enums\OrderStatus::ProduitsRecuperes, \App\Enums\OrderStatus::EnLivraison];
    $position = array_search($order->status, $etapes, true);
@endphp
<div {{ $attributes->class(['trajet']) }} style="--avance: {{ round(((int) $position) / (count($etapes) - 1), 2) }}" aria-hidden="true">
    <img src="/images/entetes/moto.webp" alt="" width="180" height="150" loading="lazy" class="trajet-moto">
    <span class="trajet-arrivee"><x-client.icon name="home" class="size-4" /></span>
</div>
