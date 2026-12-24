<?php

namespace App\Services\Cart;

use App\Models\Product;

/** Une ligne du panier : produit relu en base, quantité, instruction du client. */
final class CartLine
{
    public function __construct(
        public readonly Product $product,
        public readonly int $qty,
        public readonly ?string $note,
    ) {}

    public function unitPrice(): int
    {
        return $this->product->priceNow(); // prix flash pendant une vente flash
    }

    public function total(): int
    {
        return $this->unitPrice() * $this->qty;
    }

    public function orderable(): bool
    {
        return $this->product->isOrderable();
    }
}
