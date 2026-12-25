<?php

namespace App\Livewire\Client;

use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use Livewire\Attributes\On;
use Livewire\Component;

/** Barre flottante « Voir mon panier », affichée dès qu'un plat est ajouté. */
class CartBar extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart)
    {
        $lines = $cart->lines()->filter(fn (CartLine $l) => $l->orderable());

        return view('livewire.client.cart-bar', [
            'count' => $cart->count(),
            'total' => (int) $lines->sum(fn (CartLine $l) => $l->total()),
        ]);
    }
}
