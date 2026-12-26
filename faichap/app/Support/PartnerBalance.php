<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\SubOrderStatus;
use App\Models\PartnerSettlement;
use App\Models\SubOrder;
use Illuminate\Database\Eloquent\Builder;

/**
 * Compte d'un partenaire (section 4.9) : ventes livrées au prix partenaire, moins les règlements enregistrés.
 * Une vente n'est due qu'une fois la commande livrée.
 */
final readonly class PartnerBalance
{
    private function __construct(public int $delivered, public int $paid) {}

    public static function of(int $partnerId): self
    {
        return new self(
            (int) self::deliveredSales()->where('partner_id', $partnerId)->sum('subtotal_partner'),
            (int) PartnerSettlement::where('partner_id', $partnerId)->sum('amount'),
        );
    }

    /** Reste à verser à l'ensemble des partenaires (l'avance faite à l'un ne réduit pas la dette envers un autre). */
    public static function totalDue(): int
    {
        $paid = PartnerSettlement::query()->selectRaw('partner_id, SUM(amount) as total')->groupBy('partner_id')->pluck('total', 'partner_id');

        return self::deliveredSales()->selectRaw('partner_id, SUM(subtotal_partner) as total')->groupBy('partner_id')
            ->pluck('total', 'partner_id')
            ->sum(fn ($total, $partnerId) => (new self((int) $total, (int) ($paid[$partnerId] ?? 0)))->due());
    }

    private static function deliveredSales(): Builder
    {
        return SubOrder::query()
            ->where('status', '!=', SubOrderStatus::Refusee)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Terminee));
    }

    /** Reste à verser (jamais négatif : une avance n'est pas une dette du partenaire). */
    public function due(): int
    {
        return max(0, $this->delivered - $this->paid);
    }
}
