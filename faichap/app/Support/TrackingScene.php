<?php

namespace App\Support;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopStatus;
use App\Enums\DeliveryStopType;
use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Models\Delivery;
use App\Models\DeliveryStop;
use App\Models\Order;
use App\Models\Product;
use App\Models\SubOrder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Traduit l'état réel d'une commande (ou d'une course) pour la scène 3D du suivi :
 * une phrase claire et la position de chacun. Rien n'est inventé : tout vient des étapes validées.
 *
 * @phpstan-type Scene array{titre: string, texte: string, scene: array<string, mixed>}
 */
final class TrackingScene
{
    /** @return Scene|null  null pour une commande annulée (aucune scène). */
    public static function forOrder(Order $order): ?array
    {
        if ($order->status === OrderStatus::Annulee || $order->subOrders->isEmpty()) {
            return null;
        }

        $courier = self::acceptedCourier($order->delivery);
        [$title, $text] = self::orderMessage($order, $courier);

        return [
            'titre' => $title,
            'texte' => $text,
            'scene' => [
                'etape' => match ($order->status) {
                    OrderStatus::Terminee => 'livree',
                    OrderStatus::EnLivraison => 'route',
                    default => 'avant',
                },
                'livreur' => $courier !== null,
                'colis' => false,
                'arrivee' => 'Chez vous',
                'arrets' => $order->subOrders->map(fn (SubOrder $sub) => [
                    'nom' => $sub->partner->name,
                    'variante' => $sub->partner_id,
                    'toile' => $sub->partner->type->awning(),
                    'statut' => match ($sub->status) {
                        SubOrderStatus::EnAttente => 'attente',
                        SubOrderStatus::EnPreparation => 'cuisine',
                        default => $sub->status->value,
                    },
                    ...self::dish($sub),
                ])->values()->all(),
            ],
        ];
    }

    /** @return Scene|null */
    public static function forDelivery(Delivery $delivery): ?array
    {
        $pickups = $delivery->stops->where('type', DeliveryStopType::Retrait);

        if ($delivery->status === DeliveryStatus::Annulee || $pickups->isEmpty()) {
            return null;
        }

        $courier = self::acceptedCourier($delivery);
        [$title, $text] = match ($delivery->status) {
            DeliveryStatus::Livree => ['C’est livré !', self::deliveredAt($delivery->delivered_at)],
            DeliveryStatus::EnLivraison => ['En route !', 'Gardez votre téléphone à portée de main.'],
            default => $courier
                ? ['Livreur en piste !', "{$courier} s’occupe de votre course."]
                : ['Course enregistrée', 'Un livreur va prendre votre course en charge.'],
        };

        return [
            'titre' => $title,
            'texte' => $text,
            'scene' => [
                'etape' => match ($delivery->status) {
                    DeliveryStatus::Livree => 'livree',
                    DeliveryStatus::EnLivraison => 'route',
                    default => 'avant',
                },
                'livreur' => $courier !== null,
                'colis' => true,
                'arrivee' => 'Arrivée',
                // Les adresses ne sont jamais affichées sur cette page publique.
                'arrets' => $pickups->values()->map(fn (DeliveryStop $stop, int $i) => [
                    'nom' => $pickups->count() > 1 ? 'Retrait '.($i + 1) : 'Retrait',
                    'statut' => $stop->status === DeliveryStopStatus::Faite ? 'recuperee' : 'prete',
                    'image' => null,
                    'icone' => '📦',
                ])->all(),
            ],
        ];
    }

    /** @return array{string, string} */
    private static function orderMessage(Order $order, ?string $courier): array
    {
        $subs = $order->subOrders->where('status', '!=', SubOrderStatus::Refusee);
        $names = fn (Collection $list) => Arr::join($list->map(fn (SubOrder $s) => $s->partner->name)->all(), ', ', ' et ');
        $waiting = $subs->where('status', SubOrderStatus::EnAttente);
        $cooking = $subs->where('status', SubOrderStatus::EnPreparation);
        $picked = $subs->where('status', SubOrderStatus::Recuperee)->count();

        return match ($order->status) {
            OrderStatus::Terminee => ['Bon appétit !', self::deliveredAt($order->delivered_at)],
            OrderStatus::EnLivraison => ['En route vers vous !', 'Gardez votre téléphone à portée de main.'],
            OrderStatus::ProduitsRecuperes => ['Tout est à bord !', 'Le livreur a récupéré vos plats et va prendre la route.'],
            OrderStatus::LivreurAffecte => $courier
                ? ['Livreur en piste !', $picked > 0 ? "{$courier} a déjà récupéré vos plats dans {$picked} restaurant".($picked > 1 ? 's' : '')." sur {$subs->count()}." : "{$courier} s’occupe de votre commande."]
                : ['Livreur trouvé', 'Il doit encore confirmer la course.'],
            OrderStatus::EnPreparation => $cooking->isNotEmpty()
                ? ['Ça mijote !', $names($cooking).($cooking->count() > 1 ? ' préparent' : ' prépare').' vos plats.']
                : ['C’est prêt !', 'Un livreur va passer récupérer vos plats.'],
            OrderStatus::Confirmee => ['C’est confirmé !', 'La préparation va bientôt commencer.'],
            default => ['Commande envoyée', $waiting->isNotEmpty() ? 'Nous attendons la réponse de '.$names($waiting).'.' : 'Nous prévenons le restaurant.'],
        };
    }

    /** Prénom du livreur, une fois la course acceptée. */
    private static function acceptedCourier(?Delivery $delivery): ?string
    {
        if ($delivery?->courier_id === null || $delivery->courier_acceptance !== CourierAcceptance::Acceptee) {
            return null;
        }

        return $delivery->courier?->name ?: 'Votre livreur';
    }

    private static function deliveredAt(?Carbon $at): string
    {
        return $at ? 'Livraison confirmée à '.$at->format('H \h i').'.' : 'Livraison confirmée.';
    }

    /** @return array{image: ?string, icone: string} */
    private static function dish(SubOrder $sub): array
    {
        $item = $sub->items->first();
        // Le produit a pu être retiré du catalogue : son nom figé suffit pour l'illustration.
        $product = $item?->product ?? new Product(['name' => $item?->product_name ?? '']);

        return [
            'image' => DishPhoto::plate($product),
            'icone' => $product->cuisineCategory?->icon ?: '🍽️',
        ];
    }
}
