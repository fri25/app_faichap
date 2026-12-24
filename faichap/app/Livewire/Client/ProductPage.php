<?php

namespace App\Livewire\Client;

use App\Enums\PartnerStatus;
use App\Enums\ProductStatus;
use App\Livewire\Client\Concerns\AddsToCart;
use App\Models\Partner;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Page d'un produit : lien partageable, aperçu Open Graph (la carte 9:16 sert d'image),
 * ajout au panier et partage vers WhatsApp Statut, Instagram, Facebook (section 4.5).
 */
#[Layout('layouts.client')]
class ProductPage extends Component
{
    use AddsToCart;

    public Partner $partner;

    public Product $product;

    public int $qty = 1;

    public string $note = '';

    public function mount(Partner $partner, Product $product): void
    {
        abort_unless($partner->status === PartnerStatus::Actif && $product->status !== ProductStatus::Masque, 404);
        $this->partner = $partner;
        $this->product = $product->load('runningFlashSale');
    }

    public function add(): void
    {
        $this->addToCart($this->product->id, max(1, min(50, $this->qty)), $this->note ?: null);
        $this->reset('qty', 'note');
    }

    public function render()
    {
        $this->product->loadMissing('runningFlashSale');
        $price = number_format($this->product->priceNow(), 0, ',', ' ').' FCFA';

        return view('livewire.client.product-page', [
            'orderable' => $this->product->isOrderable(),
            'cardUrl' => route('product.card', [$this->partner, $this->product]),
            'pageUrl' => route('product', [$this->partner, $this->product]),
            'shareText' => "{$this->product->name} chez {$this->partner->name} — {$price}. Commandez sur FaiChap :",
            'price' => $price,
        ])->title($this->product->name.' — '.$this->partner->name);
    }
}
