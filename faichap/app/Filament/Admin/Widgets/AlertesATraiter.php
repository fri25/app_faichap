<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\DeliveryStatus;
use App\Enums\IncidentStatus;
use App\Enums\OrderStatus;
use App\Enums\PartnerStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Enums\SyncStatus;
use App\Filament\Admin\Concerns\ForModule;
use App\Filament\Admin\Resources\Deliveries\DeliveryResource;
use App\Filament\Admin\Resources\Incidents\IncidentResource;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Filament\Admin\Resources\Partners\PartnerResource;
use App\Models\Delivery;
use App\Models\Incident;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Setting;
use App\Models\SubOrder;
use App\Models\SyncLog;
use App\Support\Fcfa;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** Ce qui demande une action de l'équipe, du plus urgent au moins urgent (section 4.7). */
class AlertesATraiter extends Widget
{
    use ForModule;

    private const LIMIT = 8;

    protected string $view = 'filament.admin.widgets.alertes-a-traiter';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return self::allowed('commandes', 'finance', 'courses_manuelles', 'livreurs', 'partenaires_catalogues');
    }

    protected function getViewData(): array
    {
        $alerts = collect()
            ->when(self::allowed('commandes'), fn (Collection $c) => $c->concat($this->silentPartners()))
            ->when(self::allowed('livreurs'), fn (Collection $c) => $c->concat($this->incidents()))
            ->when(self::allowed('finance'), fn (Collection $c) => $c->concat($this->payments())->concat($this->refunds()))
            ->when(self::allowed('courses_manuelles'), fn (Collection $c) => $c->concat($this->deliveries()))
            ->when(self::allowed('partenaires_catalogues'), fn (Collection $c) => $c->concat($this->applications()));

        return ['alerts' => $alerts->take(self::LIMIT), 'more' => max(0, $alerts->count() - self::LIMIT)];
    }

    /** @return Collection<int, array{urgent: bool, title: string, text: string, url: string}> */
    private function silentPartners(): Collection
    {
        $minutes = (int) Setting::get('partner_response_minutes', 10);

        return SubOrder::with(['order', 'partner'])->awaitingAnswer()
            ->where('created_at', '<=', now()->subMinutes($minutes))->oldest()->get()
            ->map(fn (SubOrder $sub) => $this->alert(
                $sub->partner->name.' ne répond pas',
                $sub->order->reference.', reçue '.$sub->created_at->locale('fr')->diffForHumans(),
                OrderResource::getUrl('view', ['record' => $sub->order_id]),
                urgent: true,
            ));
    }

    private function incidents(): Collection
    {
        return Incident::with(['delivery', 'courier.user'])->where('status', '!=', IncidentStatus::Resolu)->latest()->get()
            ->map(fn (Incident $incident) => $this->alert(
                $incident->type->getLabel(),
                'Course '.$incident->delivery->reference.($incident->courier ? ', '.$incident->courier->name : ''),
                IncidentResource::getUrl(),
                urgent: true,
            ));
    }

    private function payments(): Collection
    {
        return Order::where('payment_status', PaymentStatus::EnVerification)->whereNull('cancelled_at')->oldest()->get()
            ->map(fn (Order $order) => $this->alert(
                'Paiement à vérifier',
                $order->reference.', '.$order->customer_name,
                OrderResource::getUrl('view', ['record' => $order]),
            ));
    }

    /** Commandes annulées, ou restaurant retiré, après le paiement du client. */
    private function refunds(): Collection
    {
        return Order::with('payments.refunds')->where('payment_status', PaymentStatus::Reussi)
            ->where(fn ($q) => $q->where('status', OrderStatus::Annulee)
                ->orWhereHas('subOrders', fn ($s) => $s->where('status', SubOrderStatus::Refusee)))
            ->oldest()->get()
            ->filter(fn (Order $order) => $order->refundDue() > 0)
            ->map(fn (Order $order) => $this->alert(
                'Remboursement à faire',
                $order->reference.', '.Fcfa::format($order->refundDue()).' à '.$order->customer_name,
                OrderResource::getUrl('view', ['record' => $order]),
            ));
    }

    /** Courses sans livreur alors que la préparation a commencé, et courses non transmises à l'outil de gestion. */
    private function deliveries(): Collection
    {
        $waiting = Delivery::where('status', DeliveryStatus::AAffecter)
            ->where(fn ($q) => $q->whereNull('order_id')->orWhereHas('order.subOrders', fn ($s) => $s->whereIn('status', [
                SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation, SubOrderStatus::Prete,
            ])))->count();
        $failed = SyncLog::where('status', SyncStatus::Echec)->distinct()->count('delivery_id');

        return collect([
            $waiting ? $this->alert(
                $waiting > 1 ? $waiting.' courses sans livreur' : '1 course sans livreur',
                'Affectez un livreur',
                DeliveryResource::getUrl(parameters: ['filters' => ['status' => ['values' => [DeliveryStatus::AAffecter->value]]]]),
            ) : null,
            $failed ? $this->alert(
                $failed > 1 ? $failed.' courses non transmises' : '1 course non transmise',
                'L’outil de gestion ne les a pas reçues',
                DeliveryResource::getUrl(),
            ) : null,
        ])->filter();
    }

    private function applications(): Collection
    {
        return Partner::where('status', PartnerStatus::EnValidation)->oldest()->get()
            ->map(fn (Partner $partner) => $this->alert(
                'Partenaire à valider',
                $partner->name,
                PartnerResource::getUrl('edit', ['record' => $partner]),
            ));
    }

    private function alert(string $title, string $text, string $url, bool $urgent = false): array
    {
        return compact('urgent', 'title', 'text', 'url');
    }
}
