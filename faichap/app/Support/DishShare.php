<?php

namespace App\Support;

use App\Enums\PartnerStatus;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\ShareCardGenerator;

/**
 * Partage d'un plat (section 4.5) : la carte, le lien et le message, identiques sur le site,
 * dans l'espace partenaire et dans l'admin.
 */
final readonly class DishShare
{
    private function __construct(
        public string $pageUrl,
        public string $cardUrl,
        public string $previewUrl,
        public string $offer,
        public string $text,
        public string $filename,
    ) {}

    public static function for(Product $product): self
    {
        $product->loadMissing(['partner', 'runningFlashSale']);
        $route = [$product->partner, $product];
        // L'empreinte change avec le plat (prix, photo…) : jamais d'ancienne carte gardée en mémoire.
        $images = [...$route, 'v' => app(ShareCardGenerator::class)->fingerprint($product)];
        $pageUrl = route('product', $route);
        $offer = self::offer($product);

        return new self(
            pageUrl: $pageUrl,
            cardUrl: route('product.card', $images),
            previewUrl: route('product.preview', $images),
            offer: $offer,
            text: "{$product->name} chez {$product->partner->name}\n{$offer}\nVoir le plat et commander :\n{$pageUrl}",
            filename: "faichap-{$product->slug}.jpg",
        );
    }

    /** Un plat masqué ou un partenaire inactif n'a pas de page publique : rien à partager. */
    public static function possible(Product $product): bool
    {
        return $product->status !== ProductStatus::Masque && $product->partner?->status === PartnerStatus::Actif;
    }

    public function downloadUrl(): string
    {
        return $this->cardUrl.'&telecharger=1';
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/?text='.rawurlencode($this->text);
    }

    /** Adresse du plat, lisible (sans https://). */
    public function displayUrl(): string
    {
        return preg_replace('#^https?://#', '', $this->pageUrl);
    }

    /** Réglages du bouton de partage (resources/js/partage.js). */
    public function forScript(): array
    {
        return ['carte' => $this->cardUrl, 'nom' => $this->filename, 'message' => $this->text, 'lien' => $this->pageUrl];
    }

    /** Prix annoncé : une vente flash est toujours datée, car le message reste lisible après sa fin. */
    private static function offer(Product $product): string
    {
        $fcfa = fn (int $amount) => number_format($amount, 0, ',', ' ').' FCFA';
        $price = $fcfa($product->public_price);

        return $product->isOnFlashSale()
            ? "{$price} — vente flash : {$fcfa($product->priceNow())} jusqu’au {$product->runningFlashSale->ends_at->translatedFormat('j F à H:i')}"
            : $price;
    }
}
