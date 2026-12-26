<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Filament\Admin\Concerns\ForModule;
use App\Models\SubOrder;
use Filament\Widgets\Widget;

/** Les partenaires qui vendent le plus sur 30 jours, au prix payé par les clients. */
class VentesParPartenaire extends Widget
{
    use ForModule;

    protected string $view = 'filament.admin.widgets.ventes-par-partenaire';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return self::allowed('partenaires_catalogues', 'finance');
    }

    protected function getViewData(): array
    {
        $rows = SubOrder::query()
            ->with(['partner' => fn ($q) => $q->withTrashed()])
            ->selectRaw('partner_id, SUM(subtotal_public) as sales, COUNT(*) as orders_count')
            ->where('status', '!=', SubOrderStatus::Refusee)
            ->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Annulee))
            ->groupBy('partner_id')->orderByDesc('sales')->limit(6)->get();

        return ['rows' => $rows, 'max' => max(1, (int) $rows->max('sales'))];
    }
}
