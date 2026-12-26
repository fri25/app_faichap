<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\DeliveryStatus;
use App\Enums\EarningStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Filament\Admin\Concerns\ForModule;
use App\Models\CourierEarning;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Support\Fcfa;
use App\Support\PartnerBalance;
use Carbon\CarbonInterface;
use Filament\Widgets\Widget;

/** L'argent de FaiChap sur une période, et ce qui reste à verser (section 4.9). */
class Finance extends Widget
{
    use ForModule;

    public const PERIODS = ['jour' => 'Aujourd’hui', 'semaine' => '7 jours', 'mois' => 'Ce mois-ci'];

    protected string $view = 'filament.admin.widgets.finance';

    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public string $period = 'jour';

    public static function canView(): bool
    {
        return self::allowed('finance');
    }

    public function show(string $period): void
    {
        $this->period = array_key_exists($period, self::PERIODS) ? $period : 'jour';
    }

    /** @return array<string, int> */
    public function figures(): array
    {
        $since = $this->since();
        $orders = Order::where('status', '!=', OrderStatus::Annulee)->where('created_at', '>=', $since);
        $manual = (int) Delivery::whereNull('order_id')->where('status', '!=', DeliveryStatus::Annulee)->where('created_at', '>=', $since)->sum('price');
        // Sommes séparées : en base les montants sont sans signe, une soustraction SQL pourrait échouer.
        $sum = (clone $orders)->toBase()
            ->selectRaw('SUM(total) as total, SUM(products_total) as products, SUM(discount_products) as discounts, SUM(service_fee) as fees')->first();
        $products = (int) $sum->products - (int) $sum->discounts;
        $owed = (int) SubOrder::where('status', '!=', SubOrderStatus::Refusee)->whereIn('order_id', (clone $orders)->select('id'))->sum('subtotal_partner');

        return [
            'turnover' => (int) $sum->total + $manual,
            'delivery' => (int) $sum->total - $products - (int) $sum->fees + $manual,
            'margin' => $products - $owed,
            'collected' => (int) Payment::where('status', PaymentStatus::Reussi)->where('confirmed_at', '>=', $since)->sum('amount')
                - (int) Refund::where('refunded_at', '>=', $since)->sum('amount'),
            'partners' => PartnerBalance::totalDue(),
            'couriers' => (int) CourierEarning::where('status', EarningStatus::Du)->sum('amount'),
        ];
    }

    protected function getViewData(): array
    {
        return ['figures' => array_map(Fcfa::format(...), $this->figures()), 'periods' => self::PERIODS];
    }

    private function since(): CarbonInterface
    {
        return match ($this->period) {
            'semaine' => now()->subDays(6)->startOfDay(),
            'mois' => now()->startOfMonth(),
            default => now()->startOfDay(),
        };
    }
}
