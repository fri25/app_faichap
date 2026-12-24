<?php

namespace App\Livewire\Client;

use App\Enums\PartnerStatus;
use App\Livewire\Client\Concerns\AddsToCart;
use App\Models\Partner;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Vitrine d'un restaurant ou commerce : menu par rubrique, ajout au panier. */
#[Layout('layouts.client')]
class PartnerPage extends Component
{
    use AddsToCart;

    public Partner $partner;

    public function mount(Partner $partner): void
    {
        abort_unless($partner->status === PartnerStatus::Actif, 404);
        $this->partner = $partner;
    }

    public function render()
    {
        $products = $this->partner->products()->visible()->with(['category', 'media', 'partner', 'runningFlashSale'])->orderBy('sort')->get();
        $sections = $products->groupBy(fn ($p) => $p->category?->name ?? 'Autres');

        return view('livewire.client.partner-page', [
            'sections' => $sections,
            'openNow' => $this->partner->isOpenNow(),
        ])->title($this->partner->name);
    }
}
