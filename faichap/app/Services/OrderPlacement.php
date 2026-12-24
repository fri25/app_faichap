<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryStopType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\SubOrderStatus;
use App\Events\OrderPlaced;
use App\Exceptions\WorkflowException;
use App\Models\DeliveryZone;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\TermsAcceptance;
use App\Models\TermsVersion;
use App\Models\User;
use App\Payments\PaymentManager;
use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transforme le panier en commande (section 3.1) :
 * commande globale + une sous-commande par restaurant + lignes à prix FIGÉS,
 * course avec ses étapes, lien de suivi, acceptation des CGU, paiement.
 */
class OrderPlacement
{
    public function __construct(
        private Cart $cart,
        private DeliveryFeeCalculator $fees,
        private OrderStatusResolver $resolver,
        private PaymentManager $payments,
    ) {}

    /**
     * Réserve le stock de la vente flash en cours pour cette ligne (atomique : deux clients
     * ne peuvent pas obtenir la dernière unité). Renvoie null si le produit n'est pas en vente flash.
     */
    private function reserveFlashStock(CartLine $line): ?FlashSale
    {
        $flash = $line->product->runningFlashSale;
        if ($flash === null) {
            return null;
        }

        $reserved = FlashSale::whereKey($flash->id)->running()
            ->whereRaw('sold + ? <= stock', [$line->qty])
            ->increment('sold', $line->qty);

        if ($reserved === 0) {
            $left = FlashSale::find($flash->id)?->remaining() ?? 0;
            throw new WorkflowException($left > 0
                ? "Vente flash « {$line->product->name} » : plus que {$left} disponible(s). Réduisez la quantité."
                : "La vente flash « {$line->product->name} » est terminée : retirez le produit ou rechargez le panier pour le prix normal.");
        }

        return $flash;
    }

    /**
     * @param  array{customer_name:string, customer_phone:string, delivery_zone_id:int, landmark?:?string,
     *               address_details?:?string, delivery_instructions?:?string, latitude?:?float, longitude?:?float,
     *               payment_method:string, accept_terms:bool, ip?:?string, user_agent?:?string}  $data
     */
    public function place(array $data, ?User $user = null): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new WorkflowException('Votre panier est vide.');
        }

        $unavailable = $lines->reject(fn (CartLine $l) => $l->orderable());
        if ($unavailable->isNotEmpty()) {
            throw new WorkflowException('Ces produits ne sont plus disponibles, retirez-les du panier : '
                .$unavailable->map(fn (CartLine $l) => $l->product->name)->join(', ').'.');
        }

        $zone = DeliveryZone::active()->find($data['delivery_zone_id']);
        if ($zone === null) {
            throw new WorkflowException('Choisissez un quartier desservi.');
        }

        if (blank($data['landmark'] ?? null) && blank($data['address_details'] ?? null) && empty($data['latitude'])) {
            throw new WorkflowException('Indiquez un repère, une adresse ou partagez votre position.');
        }

        $terms = TermsVersion::current();
        if ($terms && empty($data['accept_terms'])) {
            throw new WorkflowException('Veuillez accepter les conditions générales.');
        }

        $method = PaymentMethod::from($data['payment_method']);
        $phone = Phone::normalize($data['customer_phone']);

        $order = DB::transaction(function () use ($lines, $zone, $data, $user, $terms, $method, $phone) {
            $byPartner = $lines->groupBy(fn (CartLine $l) => $l->product->partner_id);

            $order = Order::create([
                'reference' => 'TMP-'.Str::uuid(),
                'user_id' => $user?->id,
                'source' => OrderSource::Site,
                'status' => OrderStatus::Recue,
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => $phone,
                'delivery_zone_id' => $zone->id,
                'zone_name' => $zone->name,
                'landmark' => $data['landmark'] ?? null,
                'address_details' => $data['address_details'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::EnAttente,
            ]);
            $order->update(['reference' => 'FC-'.(1000 + $order->id)]);

            $productsTotal = 0;
            foreach ($byPartner as $partnerId => $partnerLines) {
                $sub = $order->subOrders()->create(['partner_id' => $partnerId, 'status' => SubOrderStatus::EnAttente]);
                $public = $partner = 0;

                foreach ($partnerLines as $line) {
                    $p = $line->product;
                    $flash = $this->reserveFlashStock($line);
                    $discount = $flash ? ($p->public_price - $flash->flash_price) * $line->qty : 0;

                    // Prix figés au moment de la commande : ils ne changeront plus.
                    // Vente flash : prix public conservé, la réduction est tracée dans « discount »
                    // (le restaurant reste payé à son prix partenaire : FaiChap finance la réduction).
                    $sub->items()->create([
                        'order_id' => $order->id,
                        'product_id' => $p->id,
                        'flash_sale_id' => $flash?->id,
                        'product_name' => $p->name,
                        'quantity' => $line->qty,
                        'usual_price' => $p->usual_price,
                        'partner_price' => $p->partner_price,
                        'public_price' => $p->public_price,
                        'margin' => $p->margin,
                        'discount' => $discount,
                        'note' => $line->note,
                    ]);
                    $public += $p->public_price * $line->qty - $discount;
                    $partner += $p->partner_price * $line->qty;
                }

                $sub->update(['subtotal_public' => $public, 'subtotal_partner' => $partner]);
                $productsTotal += $public;
            }

            $order->products_total = $productsTotal;
            $order->delivery_fee = $this->fees->calculate($byPartner->count(), $zone);
            $order->recomputeTotal();
            $order->save();

            // Course : un retrait par restaurant, puis la livraison chez le client.
            $delivery = $order->delivery()->create([
                'reference' => 'CRS-'.(1000 + $order->id),
                'source' => OrderSource::Site,
                'service_type' => ServiceType::Repas,
                'status' => DeliveryStatus::AAffecter,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'amount_to_collect' => $method === PaymentMethod::Especes ? $order->total : 0,
            ]);
            $seq = 0;
            foreach ($order->subOrders()->with('partner')->get() as $sub) {
                $delivery->stops()->create([
                    'sequence' => ++$seq,
                    'type' => DeliveryStopType::Retrait,
                    'sub_order_id' => $sub->id,
                    'partner_id' => $sub->partner_id,
                    'address' => trim($sub->partner->name.' — '.($sub->partner->landmark ?? $sub->partner->address ?? '')),
                    'latitude' => $sub->partner->latitude,
                    'longitude' => $sub->partner->longitude,
                ]);
            }
            $delivery->stops()->create([
                'sequence' => ++$seq,
                'type' => DeliveryStopType::Livraison,
                'address' => collect([$zone->name, $order->landmark, $order->address_details])->filter()->join(' — '),
                'latitude' => $order->latitude,
                'longitude' => $order->longitude,
            ]);

            $order->trackingLink()->create(['delivery_id' => $delivery->id]);

            if ($terms) {
                TermsAcceptance::create([
                    'terms_version_id' => $terms->id,
                    'user_id' => $user?->id,
                    'order_id' => $order->id,
                    'phone' => $phone,
                    'ip_address' => $data['ip'] ?? null,
                    'user_agent' => isset($data['user_agent']) ? mb_substr($data['user_agent'], 0, 255) : null,
                    'accepted_at' => now(),
                ]);
            }

            $this->payments->for($method)->initiate($order);
            $this->resolver->refresh($order);

            return $order;
        });

        $this->cart->clear();
        OrderPlaced::dispatch($order);
        activity('commandes')->performedOn($order)->causedBy($user)->log('Commande passée sur le site');

        return $order->refresh();
    }
}
