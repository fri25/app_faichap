<?php

namespace App\Livewire\Client;

use App\Services\Cart\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

/** Bouton panier de l'en-tête, mis à jour à chaque ajout. */
class CartBadge extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart)
    {
        return view('livewire.client.cart-badge', ['count' => $cart->count()]);
    }
}
