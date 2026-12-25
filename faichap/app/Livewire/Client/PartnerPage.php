<?php

namespace App\Livewire\Client;

use App\Enums\PartnerStatus;
use App\Livewire\Client\Concerns\AddsToCart;
use App\Models\Partner;
use App\Models\Product;
use App\Support\DishPhoto;
use App\Support\Sky;
use Illuminate\Support\Collection;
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

    /**
     * Devanture 3D : l'enseigne et jusqu'à 8 plats à faire tourner, ceux qu'on peut commander d'abord.
     *
     * @param  Collection<int, Product>  $products
     */
    private function showcase(Collection $products, bool $openNow): array
    {
        return [
            'nom' => $this->partner->name,
            'variante' => $this->partner->id,
            'toile' => $this->partner->type->awning(),
            'ouvert' => $openNow,
            'plats' => $products
                ->sortByDesc(fn (Product $p) => [$p->isOrderable(), DishPhoto::plate($p) !== null])
                ->take(8)
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'nom' => $p->name,
                    'prix' => number_format($p->priceNow(), 0, ',', ' ').' F',
                    'image' => DishPhoto::plate($p),
                    'icone' => $p->cuisineCategory?->icon ?: '🍽️',
                    'commandable' => $p->isOrderable(),
                ])->values()->all(),
        ];
    }

    public function render()
    {
        $products = $this->partner->products()->visible()->with(['category', 'media', 'partner', 'runningFlashSale', 'cuisineCategory'])->orderBy('sort')->get();
        $sections = $products->groupBy(fn ($p) => $p->category?->name ?? 'Autres');

        return view('livewire.client.partner-page', [
            'sections' => $sections,
            'openNow' => $openNow = $this->partner->isOpenNow(),
            'showcase' => $this->showcase($products, $openNow),
            'moment' => Sky::moment(),
        ])->title($this->partner->name);
    }
}
