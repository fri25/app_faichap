<?php

namespace App\Livewire\Courier;

use App\Enums\DeliveryStatus;
use App\Enums\EarningStatus;
use App\Models\CourierEarning;
use App\Models\Delivery;
use App\Services\CourierEarningCalculator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Courses livrées et gains du livreur (section 4.8). */
#[Layout('layouts.courier')]
#[Title('Historique & gains')]
class HistoryPage extends Component
{
    use WithPagination;

    public function render(CourierEarningCalculator $calculator)
    {
        $courier = auth()->user()->courier;
        $earnings = CourierEarning::where('courier_id', $courier->id);

        return view('livewire.courier.history-page', [
            'today' => (int) (clone $earnings)->whereDate('created_at', today())->sum('amount'),
            'month' => (int) (clone $earnings)->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'due' => (int) (clone $earnings)->where('status', EarningStatus::Du)->sum('amount'),
            'deliveredToday' => Delivery::where('courier_id', $courier->id)->where('status', DeliveryStatus::Livree)->whereDate('delivered_at', today())->count(),
            'rule' => $calculator->rule(),
            'deliveries' => Delivery::with(['earning', 'order'])
                ->where('courier_id', $courier->id)
                ->where('status', DeliveryStatus::Livree)
                ->latest('delivered_at')
                ->paginate(20),
        ]);
    }
}
