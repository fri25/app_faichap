<?php

namespace App\Livewire\Client;

use App\Enums\PartnerType;
use App\Livewire\Client\Concerns\AddsToCart;
use App\Models\CuisineCategory;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Support\DishPhoto;
use App\Support\Sky;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Accueil (maquette client) : catégories, ventes flash, recommandations, meilleurs deals,
 * puis la liste des restaurants et commerces avec recherche et filtres.
 */
#[Layout('layouts.client')]
#[Title('Restaurants et commerces à Natitingou')]
class Home extends Component
{
    use AddsToCart;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'categorie', except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(as: 'ouverts', except: false)]
    public bool $openOnly = false;

    /** Arrêts de la planète 3D : utiles au premier affichage seulement (zone ignorée ensuite par Livewire). */
    protected array $stops = [];

    public function mount(): void
    {
        $this->stops = $this->tourStops($this->products()->orderBy('sort')->get());
    }

    /** Arrêts de la tournée : un plat par restaurant, restaurants ouverts d'abord. */
    private function tourStops(Collection $products): array
    {
        $stops = $products->groupBy('partner_id')
            ->map(fn (Collection $dishes) => $dishes->sortByDesc(fn (Product $p) => [$p->isOrderable(), $p->isOnFlashSale(), DishPhoto::roundFor($p) !== null, DishPhoto::forProduct($p) !== null])->first())
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'nom' => $p->partner->name,
                'variante' => $p->partner_id, // même façade sur toutes les pages
                'type' => $p->partner->type->getLabel(),
                'toile' => $p->partner->type->awning(),
                'plat' => $p->name,
                'prix' => number_format($p->priceNow(), 0, ',', ' ').' F',
                'image' => DishPhoto::plate($p),
                'icone' => $p->cuisineCategory?->icon ?: '🍽️',
                'url' => route('partner', $p->partner),
                'commandable' => $p->isOrderable(),
            ]);
        $open = $stops->where('commandable', true);

        // La ville reste peuplée la nuit, quand presque tout est fermé.
        $city = $open->count() >= 3 ? $open : $stops->sortByDesc('commandable');

        // Les types alternent : la ville montre toutes les couleurs, pas une rangée de stands rouges.
        $rank = [];

        return $city->sortBy(function (array $stop) use (&$rank) {
            return $rank[$stop['type']] = ($rank[$stop['type']] ?? 0) + 1;
        })->take(8)->values()->all();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'category', 'type', 'openOnly');
    }

    /** Choix d'une catégorie (un second clic la retire). */
    public function pickCategory(string $slug): void
    {
        $this->category = $this->category === $slug ? '' : $slug;
    }

    public function render()
    {
        $term = trim($this->search);
        $category = $this->category !== '' ? CuisineCategory::active()->where('slug', $this->category)->first() : null;
        $browsing = $term === '' && $category === null;

        $partners = Partner::active()
            ->with(['zone', 'media', 'products' => fn ($q) => $q->visible()->select('id', 'partner_id', 'name')->orderBy('sort')])
            ->when($category, fn ($q) => $q->whereHas('products', fn ($p) => $p->visible()->where('cuisine_category_id', $category->id)))
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('category', 'like', "%{$term}%")
                ->orWhereHas('products', fn ($p) => $p->visible()->where('name', 'like', "%{$term}%"))))
            ->orderBy('name')
            ->get()
            ->map(fn (Partner $p) => tap($p, fn ($p) => $p->open_now = $p->isOpenNow()))
            ->when($this->openOnly, fn ($c) => $c->filter->open_now)
            ->sortByDesc('open_now')
            ->values();

        // Plats correspondant à la recherche ou à la catégorie choisie.
        $products = $browsing ? collect() : $this->products()
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
            ->when($category, fn ($q) => $q->where('cuisine_category_id', $category->id))
            ->limit(24)
            ->get();

        $flash = $browsing ? $this->flashProducts() : collect();

        return view('livewire.client.home', [
            'moment' => Sky::moment(),
            'stops' => $this->stops,
            'partners' => $partners,
            'products' => $products,
            'activeCategory' => $category,
            'browsing' => $browsing,
            'categories' => CuisineCategory::active()->with('media')->get(),
            'types' => PartnerType::cases(),
            'flash' => $flash,
            'flashEndsAt' => $flash->min(fn (Product $p) => $p->runningFlashSale->ends_at),
            'recommended' => $browsing ? $this->recommended() : collect(),
            'deals' => $browsing ? $this->deals() : collect(),
        ]);
    }

    /** Produits visibles chez des partenaires actifs, avec ce qu'il faut pour les afficher. */
    private function products(): Builder
    {
        return Product::visible()
            ->with(['partner.media', 'media', 'runningFlashSale', 'cuisineCategory'])
            ->whereHas('partner', fn ($q) => $q->active());
    }

    /** « Ventes Flash » : ventes en cours, commandables maintenant. */
    private function flashProducts(): Collection
    {
        return $this->products()
            ->whereHas('flashSales', fn ($q) => $q->running())
            ->get()
            ->filter(fn (Product $p) => $p->isOrderable() && $p->isOnFlashSale())
            ->sortBy(fn (Product $p) => $p->runningFlashSale->ends_at)
            ->values();
    }

    /** « Recommandé pour vous » : les plats les plus commandés ces 30 derniers jours. */
    private function recommended(): Collection
    {
        $popular = OrderItem::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('product_id')
            ->selectRaw('product_id, SUM(quantity) as total')
            ->groupBy('product_id')
            ->orderByDesc('total')
            ->limit(30)
            ->pluck('product_id');

        $products = $this->products()->whereIn('id', $popular)->get()
            ->filter->isOrderable()
            ->sortBy(fn (Product $p) => $popular->search($p->id))
            ->values();

        // Pas encore assez d'historique : compléter avec d'autres plats disponibles.
        if ($products->count() < 10) {
            $products = $products->concat(
                $this->products()->whereNotIn('id', $products->pluck('id'))->where('status', 'disponible')
                    ->orderBy('sort')->orderBy('id')->limit(20)->get()->filter->isOrderable() // ordre stable : pas de mélange à chaque rafraîchissement
            );
        }

        return $products->take(10)->values();
    }

    /** « Profitez des meilleurs deals » : prix barrés (hors ventes flash, déjà affichées plus haut). */
    private function deals(): Collection
    {
        return $this->products()
            ->whereNotNull('compare_at_price')
            ->whereColumn('compare_at_price', '>', 'public_price')
            ->get()
            ->filter(fn (Product $p) => $p->isOrderable() && ! $p->isOnFlashSale())
            ->sortByDesc(fn (Product $p) => $p->discountPercent())
            ->take(10)
            ->values();
    }
}
