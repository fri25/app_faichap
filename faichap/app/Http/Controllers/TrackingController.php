<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\TrackingLink;
use Illuminate\Contracts\View\View;

/**
 * Lien de suivi sans inscription (section 4.4).
 * N'affiche que les étapes et l'avancement, aucune donnée personnelle sensible.
 */
class TrackingController extends Controller
{
    public function __invoke(string $token): View
    {
        $link = TrackingLink::with(['order.subOrders.partner', 'delivery.stops'])
            ->where('token', $token)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->firstOrFail();

        $link->forceFill(['last_viewed_at' => now()])->saveQuietly();

        $order = $link->order;
        $steps = collect(OrderStatus::cases())->reject(fn ($s) => $s === OrderStatus::Annulee)->values();

        return view('tracking.show', [
            'link' => $link,
            'order' => $order,
            'delivery' => $link->delivery ?? $order?->delivery,
            'steps' => $steps,
            'currentIndex' => $order ? $steps->search($order->status) : null,
        ]);
    }
}
