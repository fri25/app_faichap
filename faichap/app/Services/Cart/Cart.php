<?php

namespace App\Services\Cart;

use App\Models\DeliveryZone;
use App\Models\Product;
use App\Services\DeliveryFeeCalculator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Panier multi-restaurants, conservé en session (commande possible sans compte).
 * Stocke seulement id produit → quantité + note ; les prix sont toujours relus en base.
 */
class Cart
{
    private const KEY = 'cart.items';

    public const MAX_QTY = 50;

    public function __construct(private Session $session, private DeliveryFeeCalculator $fees) {}

    /** @return array<int, array{qty:int, note:?string}> */
    public function raw(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function add(Product $product, int $qty = 1, ?string $note = null): void
    {
        $items = $this->raw();
        $current = $items[$product->id]['qty'] ?? 0;
        $items[$product->id] = [
            'qty' => min(self::MAX_QTY, $current + max(1, $qty)),
            'note' => filled($note) ? mb_substr(trim($note), 0, 200) : ($items[$product->id]['note'] ?? null),
        ];
        $this->session->put(self::KEY, $items);
    }

    public function setQuantity(int $productId, int $qty): void
    {
        $items = $this->raw();
        if ($qty <= 0) {
            unset($items[$productId]);
        } elseif (isset($items[$productId])) {
            $items[$productId]['qty'] = min(self::MAX_QTY, $qty);
        }
        $this->session->put(self::KEY, $items);
    }

    public function remove(int $productId): void
    {
        $this->setQuantity($productId, 0);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum(array_column($this->raw(), 'qty'));
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    /**
     * Lignes avec produits relus en base. Les produits supprimés disparaissent ;
     * les produits devenus indisponibles restent visibles mais marqués.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();
        if ($raw === []) {
            return collect();
        }

        $products = Product::with(['partner.media', 'category', 'media', 'runningFlashSale', 'cuisineCategory'])->whereIn('id', array_keys($raw))->get()->keyBy('id');

        return collect($raw)
            ->filter(fn ($item, $id) => $products->has($id))
            ->map(fn ($item, $id) => new CartLine($products[$id], (int) $item['qty'], $item['note'] ?? null))
            ->values();
    }

    /** Lignes regroupées par point de retrait (un groupe par partenaire). */
    public function groups(): Collection
    {
        return $this->lines()->groupBy(fn (CartLine $l) => $l->product->partner_id)->values();
    }

    /**
     * Récapitulatif des montants pour la zone choisie.
     *
     * @return array{products:int, pickups:int, fee:array{base:int, extra_pickups:int, zone:int, distance:int, total:int}, total:int, unavailable:int}
     */
    public function summary(?DeliveryZone $zone): array
    {
        $lines = $this->lines()->filter(fn (CartLine $l) => $l->orderable());
        $products = $lines->sum(fn (CartLine $l) => $l->total());
        $pickups = $lines->pluck('product.partner_id')->unique()->count();
        $fee = $this->fees->breakdown($pickups, $zone);

        return [
            'products' => (int) $products,
            'pickups' => $pickups,
            'fee' => $fee,
            'total' => (int) $products + $fee['total'],
            'unavailable' => $this->lines()->reject(fn (CartLine $l) => $l->orderable())->count(),
        ];
    }
}
