<?php

namespace App\Filament\Partenaire\Widgets;

use App\Support\PartnerBalance;
use Filament\Widgets\Widget;

/** Ce que FaiChap doit au restaurant, et les derniers règlements reçus (section 4.9). */
class MesReglements extends Widget
{
    protected string $view = 'filament.partenaire.widgets.mes-reglements';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $partner = auth()->user()->partner;

        return [
            'balance' => PartnerBalance::of($partner?->id ?? 0),
            'settlements' => $partner?->settlements()->latest('paid_at')->limit(5)->get() ?? collect(),
        ];
    }
}
