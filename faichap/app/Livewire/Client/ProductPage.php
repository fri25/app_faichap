<?php

namespace App\Livewire\Client;

use App\Enums\PartnerStatus;
use App\Enums\ProductStatus;
use App\Livewire\Client\Concerns\AddsToCart;
use App\Models\Partner;
use App\Models\Product;
use App\Support\DishPhoto;
use App\Support\DishShare;
use App\Support\Sky;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Page d'un produit : lien partageable avec son aperçu (Open Graph),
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

        return view('livewire.client.product-page', [
            'orderable' => $this->product->isOrderable(),
            'closed' => $this->product->status === ProductStatus::Disponible && ! $this->partner->isOpenNow(),
            'share' => DishShare::for($this->product),
            'moment' => Sky::moment(),
            'illustrated' => ! $this->product->hasMedia('photo') && DishPhoto::forProduct($this->product) !== null,
            'others' => $this->partner->products()->visible()->whereKeyNot($this->product->id)
                ->with(['media', 'partner', 'runningFlashSale', 'cuisineCategory'])->orderBy('sort')->get()
                ->filter->isOrderable()->take(8)->values(),
        ])->title($this->product->name.' — '.$this->partner->name);
    }
}
