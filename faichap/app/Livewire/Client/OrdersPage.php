<?php

namespace App\Livewire\Client;

use App\Services\Cart\Cart;
use App\Support\ClientContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Commandes du compte, ou passées depuis ce navigateur sans compte. */
#[Layout('layouts.client')]
#[Title('Mes commandes')]
class OrdersPage extends Component
{
    /** Remet au panier les produits encore disponibles d'une commande. */
    public function reorder(int $orderId): void
    {
        $order = ClientContext::orders()->firstWhere('id', $orderId);
        abort_if($order === null, 404);

        $added = 0;
        foreach ($order->items()->with('product.partner')->get() as $item) {
            if ($item->product?->isOrderable()) {
                app(Cart::class)->add($item->product, $item->quantity, $item->note);
                $added++;
            }
        }

        $this->dispatch('cart-updated');
        $this->dispatch('toast', text: $added ? 'Produits disponibles ajoutés au panier' : 'Aucun produit de cette commande n’est disponible');
    }

    public function render()
    {
        return view('livewire.client.orders-page', ['orders' => ClientContext::orders()]);
    }
}
