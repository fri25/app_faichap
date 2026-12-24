<?php

namespace App\Livewire\Client\Concerns;

use App\Models\Product;
use App\Services\Cart\Cart;

/** Ajout au panier depuis une liste de produits ou une fiche produit. */
trait AddsToCart
{
    public function addToCart(int $productId, int $qty = 1, ?string $note = null): void
    {
        $product = Product::with('partner')->find($productId);

        if (! $product || ! $product->isOrderable()) {
            $this->dispatch('toast', text: 'Ce produit n’est pas disponible pour le moment.');

            return;
        }

        app(Cart::class)->add($product, max(1, min(50, $qty)), $note);
        $this->dispatch('cart-updated');
        $this->dispatch('toast', text: $product->name.' ajouté au panier');
    }
}
