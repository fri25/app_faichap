@use('App\Filament\Partenaire\Resources\SubOrders\Tables\SubOrdersTable')
@use('App\Support\Fcfa')
@php($order = $getRecord())
@php($late = ! $order->isCancelled() && SubOrdersTable::isLate($order))
<div class="w-full space-y-3">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="titre-carte text-gray-950 dark:text-white">{{ $order->order->reference }}</p>
            <p @class(['mt-0.5 text-sm', 'font-bold text-danger-600 dark:text-danger-400' => $late, 'text-gray-500 dark:text-gray-400' => ! $late])>
                {{ $order->created_at->isToday() ? 'Reçue à '.$order->created_at->format('H:i') : 'Reçue le '.$order->created_at->format('d/m à H:i') }}{{ $late ? ' : répondez vite' : ($order->prep_minutes ? ' · préparation '.$order->prep_minutes.' min' : '') }}
            </p>
        </div>
        @if ($order->isCancelled())
            <span class="shrink-0"><x-filament::badge color="danger">Annulée</x-filament::badge></span>
        @else
            <span class="shrink-0"><x-filament::badge :color="$order->status->getColor()">{{ $order->status->getLabel() }}</x-filament::badge></span>
        @endif
    </div>
    @include('filament.partenaire.produits', ['items' => $order->items])
    <p class="flex items-baseline justify-between gap-3 border-t-2 border-dashed border-gray-200 pt-3 text-sm dark:border-white/10">
        <span class="text-gray-600 dark:text-gray-400">Vous recevez</span>
        <span class="text-lg font-extrabold text-gray-950 tabular-nums dark:text-white">{{ Fcfa::format($order->subtotal_partner) }}</span>
    </p>
</div>
