{{-- Fiche d'une commande : produits et montant dû au restaurant, à son prix partenaire. --}}
@php($order = $getRecord())
<div>
    @include('filament.partenaire.produits', ['items' => $order->items, 'prix' => true])
    <p class="mt-1 flex items-baseline justify-between gap-3 border-t-2 border-dashed border-gray-200 pt-4 dark:border-white/10">
        <span class="font-bold">Vous recevez de FaiChap</span>
        <span class="text-2xl font-extrabold text-gray-950 tabular-nums dark:text-white">{{ \App\Support\Fcfa::format($order->subtotal_partner) }}</span>
    </p>
</div>