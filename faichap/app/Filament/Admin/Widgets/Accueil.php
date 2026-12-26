<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Admin\Concerns\ForModule;
use App\Filament\Admin\Resources\Couriers\CourierResource;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Partner;
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

/** Bandeau d'accueil de l'équipe FaiChap et état des commandes en direct. */
class Accueil extends Widget
{
    use ForModule;

    /** Étapes d'une commande, regroupées comme dans la maquette. */
    private const STEPS = [
        'waiting' => [OrderStatus::Recue, OrderStatus::EnAttente],
        'kitchen' => [OrderStatus::Confirmee, OrderStatus::EnPreparation, OrderStatus::LivreurAffecte, OrderStatus::ProduitsRecuperes],
        'road' => [OrderStatus::EnLivraison],
    ];

    protected string $view = 'filament.admin.widgets.accueil';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $data = [
            'name' => Str::before(auth()->user()->name, ' '),
            'date' => Str::ucfirst(now()->locale('fr')->translatedFormat('l j F')),
            'orders' => null,
            'couriers' => null,
        ];

        if (self::allowed('commandes')) {
            $today = Order::whereDate('created_at', today());
            $data['orders'] = [
                'today' => (clone $today)->count(),
                'done' => Order::where('status', OrderStatus::Terminee)->whereDate('delivered_at', today())->count(),
                'cancelled' => (clone $today)->where('status', OrderStatus::Annulee)->count(),
                'open' => Partner::active()->get()->filter->isOpenNow()->count(),
                'partners' => Partner::active()->count(),
            ];

            foreach (self::STEPS as $step => $statuses) {
                $data['orders'][$step] = Order::whereIn('status', $statuses)->count();
                $data['orders'][$step.'Url'] = OrderResource::getUrl(parameters: ['filters' => ['status' => ['values' => array_column($statuses, 'value')]]]);
            }
            $data['orders']['todayUrl'] = OrderResource::getUrl(parameters: ['filters' => ['today' => ['isActive' => true]]]);
        }

        if (self::allowed('livreurs')) {
            $active = Courier::where('is_active', true);
            $data['couriers'] = [
                'available' => (clone $active)->where('is_available', true)->count(),
                'total' => $active->count(),
                'url' => CourierResource::getUrl(),
            ];
        }

        return $data;
    }
}
