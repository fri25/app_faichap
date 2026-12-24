<?php

namespace App\Support;

use App\Models\DeliveryZone;
use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Contexte du client sur le site : quartier de livraison choisi
 * et commandes passées depuis ce navigateur (commande sans compte).
 */
final class ClientContext
{
    public static function zone(): ?DeliveryZone
    {
        $id = session('client.zone_id');
        $zone = $id ? DeliveryZone::active()->find($id) : null;

        return $zone ?? DeliveryZone::active()->first();
    }

    public static function setZone(int $zoneId): void
    {
        if (DeliveryZone::active()->whereKey($zoneId)->exists()) {
            session(['client.zone_id' => $zoneId]);
        }
    }

    /** Mémorise une commande passée sans compte, pour la retrouver dans « Mes commandes ». */
    public static function rememberOrder(Order $order): void
    {
        $ids = session('client.order_ids', []);
        array_unshift($ids, $order->id);
        session(['client.order_ids' => array_slice(array_unique($ids), 0, 20)]);
    }

    /** Commandes du compte connecté, ou à défaut celles passées depuis ce navigateur. */
    public static function orders(): Collection
    {
        $query = Order::with(['trackingLink', 'subOrders.partner'])->latest();

        if (auth()->check()) {
            return $query->where(fn ($q) => $q->where('user_id', auth()->id())
                ->orWhereIn('id', session('client.order_ids', [])))->limit(30)->get();
        }

        $ids = session('client.order_ids', []);

        return $ids ? $query->whereIn('id', $ids)->get() : collect();
    }

    public static function contact(): array
    {
        return config('faichap.contact');
    }

    public static function whatsappUrl(string $message): string
    {
        return 'https://wa.me/'.config('faichap.contact.whatsapp').'?text='.rawurlencode($message);
    }
}
