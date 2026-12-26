<?php

namespace App\Filament\Actions;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Services\DeliveryWorkflow;
use App\Services\OrderWorkflow;
use App\Support\Roles;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Actions de FaiChap sur une commande globale.
 * L'argent (valider ou rejeter un paiement, rembourser) est réservé au module « finance » : administrateur et comptable.
 * Celui qui traite les commandes ne peut donc pas valider lui-même un paiement.
 */
final class OrderActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::confirmPayment(), self::rejectPayment(), self::assignCourier(), self::adjustFee(), self::refund(), self::cancel(), self::openTracking()];
    }

    /** Validation manuelle d'un paiement Mobile Money (référence vérifiée sur le relevé). */
    public static function confirmPayment(): Action
    {
        return Action::make('confirmPayment')->authorize(Roles::permission('finance'))
            ->label('Valider le paiement')->icon('heroicon-o-banknotes')->color('success')
            ->visible(fn (Order $record) => $record->payment_status === PaymentStatus::EnVerification)
            ->requiresConfirmation()
            ->modalDescription(function (Order $record) {
                $p = $record->payments()->where('status', PaymentStatus::EnVerification)->latest()->first();

                return $p ? sprintf('Vérifiez sur le relevé %s : %s FCFA, référence %s.', $p->method->getLabel(), number_format($p->amount, 0, ',', ' '), $p->provider_reference) : null;
            })
            ->action(fn (Order $record) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->confirmPayment($record, auth()->user()),
                'Paiement validé',
            ));
    }

    public static function rejectPayment(): Action
    {
        return Action::make('rejectPayment')->authorize(Roles::permission('finance'))
            ->label('Rejeter le paiement')->icon('heroicon-o-no-symbol')->color('danger')
            ->visible(fn (Order $record) => $record->payment_status === PaymentStatus::EnVerification)
            ->schema([Textarea::make('reason')->label('Motif')->required()->default('Transaction introuvable sur le relevé')])
            ->action(fn (Order $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->rejectPayment($record, $data['reason'], auth()->user()),
                'Paiement rejeté',
            ));
    }

    /** Raccourci : affecter le livreur de la course depuis la fiche commande. */
    public static function assignCourier(): Action
    {
        return Action::make('assignCourier')->authorize(Roles::permission('commandes'))
            ->label(fn (Order $record) => $record->delivery?->courier_id ? 'Réaffecter le livreur' : 'Affecter un livreur')
            ->icon('heroicon-o-truck')->color('primary')
            ->visible(fn (Order $record) => $record->delivery !== null
                && in_array($record->delivery->status, [DeliveryStatus::AAffecter, DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], true)
                && $record->status !== OrderStatus::Annulee)
            ->schema([
                Select::make('courier_id')->label('Livreur')->options(fn () => DeliveryActions::courierOptions())->required()->searchable(),
            ])
            ->action(fn (Order $record, array $data) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->assign($record->delivery, Courier::findOrFail($data['courier_id']), auth()->user()),
                'Livreur affecté : il doit maintenant accepter la course',
            ));
    }

    public static function adjustFee(): Action
    {
        return Action::make('adjustFee')->authorize(Roles::permission('commandes'))
            ->label('Ajuster les frais')->icon('heroicon-o-adjustments-horizontal')->color('gray')
            ->visible(fn (Order $record) => ! in_array($record->status, [OrderStatus::Annulee, OrderStatus::Terminee, OrderStatus::EnLivraison], true))
            ->modalDescription(fn (Order $record) => sprintf('Frais calculés : %s FCFA. Indiquez l’ajustement (négatif pour une réduction).', number_format($record->delivery_fee, 0, ',', ' ')))
            ->schema([
                TextInput::make('adjustment')->label('Ajustement')->suffix('FCFA')->integer()->required()
                    ->default(fn (Order $record) => $record->delivery_fee_adjustment),
                TextInput::make('reason')->label('Motif')->required(),
            ])
            ->action(fn (Order $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->adjustDeliveryFee($record, (int) $data['adjustment'], $data['reason'], auth()->user()),
                'Frais de livraison ajustés',
            ));
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')->authorize(Roles::permission('commandes'))
            ->label('Annuler la commande')->icon('heroicon-o-x-circle')->color('danger')
            ->visible(fn (Order $record) => ! in_array($record->status, [OrderStatus::Annulee, OrderStatus::Terminee], true)
                && $record->delivery?->status !== DeliveryStatus::EnLivraison)
            ->modalDescription('Restaurants et livreur seront informés. Si le client a payé, la comptabilité est prévenue du remboursement à faire.')
            ->schema([Textarea::make('reason')->label('Motif d’annulation')->required()])
            ->action(fn (Order $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->cancel($record, $data['reason'], auth()->user()),
                'Commande annulée',
            ));
    }

    /** Remboursement réel, après annulation ou refus d'un restaurant (montant trop perçu). */
    public static function refund(): Action
    {
        return Action::make('refund')->authorize(Roles::permission('finance'))
            ->label('Enregistrer un remboursement')->icon('heroicon-o-arrow-uturn-left')->color('warning')
            ->visible(fn (Order $record) => $record->payment_status === PaymentStatus::Reussi
                && ($record->status === OrderStatus::Annulee || $record->subOrders->contains(fn ($s) => $s->status->value === 'refusee')))
            ->schema([
                TextInput::make('amount')->label('Montant remboursé')->suffix('FCFA')->integer()->minValue(1)->required()
                    ->default(fn (Order $record) => $record->refundDue()),
                TextInput::make('reference')->label('Référence de la transaction de remboursement'),
                Textarea::make('reason')->label('Motif')->required()->default(fn (Order $record) => $record->cancel_reason),
            ])
            ->action(fn (Order $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->recordRefund($record, (int) $data['amount'], $data['reason'], $data['reference'] ?? null, auth()->user()),
                'Remboursement enregistré',
            ));
    }

    public static function openTracking(): Action
    {
        return Action::make('tracking')
            ->label('Lien de suivi')->icon('heroicon-o-link')->color('gray')
            ->visible(fn (Order $record) => $record->trackingLink !== null)
            ->url(fn (Order $record) => $record->trackingLink?->url, shouldOpenInNewTab: true);
    }
}
