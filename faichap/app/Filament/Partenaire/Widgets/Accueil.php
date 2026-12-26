<?php

namespace App\Filament\Partenaire\Widgets;

use App\Enums\SubOrderStatus;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use App\Support\Fcfa;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

/** Bandeau d'accueil du restaurant : ouvert ou fermé, et les chiffres du jour. */
#[On('commandes-changees')]
class Accueil extends Widget
{
    protected string $view = 'filament.partenaire.widgets.accueil';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $partner = auth()->user()->partner;
        $orders = SubOrderResource::getEloquentQuery();
        $today = (clone $orders)->whereDate('created_at', today());
        $sold = (clone $today)->where('status', '!=', SubOrderStatus::Refusee)
            ->whereHas('order', fn ($q) => $q->whereNull('cancelled_at'));

        return [
            'partner' => $partner,
            'open' => $partner?->isOpenNow() ?? false,
            'hours' => $partner?->todayHours(),
            'awaiting' => (clone $orders)->awaitingAnswer()->count(),
            'inKitchen' => (clone $orders)->inProgress()->whereIn('status', [SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation])->count(),
            'ready' => (clone $orders)->inProgress()->where('status', SubOrderStatus::Prete)->count(),
            'received' => $today->count(),
            'sales' => Fcfa::format($sold->sum('subtotal_partner')),
            'ordersUrl' => SubOrderResource::getUrl(),
        ];
    }
}
