{{-- Produits d'une commande, avec la demande du client bien visible. « prix » : détail des montants (fiche). --}}
@use('App\Support\Fcfa')
<ul @class(['space-y-2' => empty($prix), 'divide-y divide-gray-200 dark:divide-white/10' => ! empty($prix)])>
    @foreach ($items as $item)
        <li @class(['flex gap-2.5', 'py-3 first:pt-0' => ! empty($prix)])>
            <span class="grid h-7 min-w-7 shrink-0 place-items-center rounded-full bg-primary-100 px-1.5 text-sm font-extrabold text-primary-800 tabular-nums dark:bg-white/10 dark:text-white">{{ $item->quantity }}</span>
            <span class="min-w-0 flex-1 pt-0.5">
                <span class="font-bold text-gray-950 dark:text-white">{{ $item->product_name }}</span>
                @if (! empty($prix) && $item->quantity > 1)
                    <span class="block text-sm text-gray-500 dark:text-gray-400">{{ Fcfa::format($item->partner_price) }} l’unité</span>
                @endif
                @if ($item->note)
                    <span class="mt-1 block w-fit rounded-xl bg-jaune-clair px-2.5 py-1 text-sm font-bold text-encre">{{ $item->note }}</span>
                @endif
            </span>
            @if (! empty($prix))
                <span class="pt-0.5 font-bold whitespace-nowrap text-gray-950 tabular-nums dark:text-white">{{ Fcfa::format($item->partner_price * $item->quantity) }}</span>
            @endif
        </li>
    @endforeach
</ul>