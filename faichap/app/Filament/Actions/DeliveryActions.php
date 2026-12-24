<?php

namespace App\Filament\Actions;

use App\Enums\CourierAcceptance;
use App\Enums\DeliveryStatus;
use App\Enums\IncidentType;
use App\Models\Courier;
use App\Models\Delivery;
use App\Services\DeliveryWorkflow;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/** Actions de FaiChap sur une course (affectation, suivi de tournée, incidents). */
final class DeliveryActions
{
    /** @return list<Action|ActionGroup> */
    public static function all(): array
    {
        return [
            self::assign(),
            ActionGroup::make([self::confirmForCourier(true), self::confirmForCourier(false)])
                ->label('Réponse du livreur')->icon('heroicon-o-phone')->button()->color('gray'),
            self::depart(),
            self::complete(),
            self::reportIncident(),
            self::cancelManual(),
        ];
    }

    /** Liste des livreurs actifs, disponibles d'abord, avec leur charge en cours. */
    public static function courierOptions(): array
    {
        return Courier::with('user')
            ->where('is_active', true)
            ->withCount(['deliveries as ongoing' => fn ($q) => $q->whereIn('status', [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation, DeliveryStatus::EnLivraison])])
            ->orderByDesc('is_available')
            ->get()
            ->mapWithKeys(fn (Courier $c) => [$c->id => sprintf('%s — %s, %d course(s) en cours', $c->name, $c->is_available ? 'disponible' : 'indisponible', $c->ongoing)])
            ->all();
    }

    public static function assign(): Action
    {
        return Action::make('assign')
            ->label(fn (Delivery $record) => $record->courier_id ? 'Réaffecter' : 'Affecter un livreur')
            ->icon('heroicon-o-truck')->color('primary')
            ->visible(fn (Delivery $record) => in_array($record->status, [DeliveryStatus::AAffecter, DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], true))
            ->schema([
                Select::make('courier_id')->label('Livreur')->options(fn () => self::courierOptions())->required()->searchable()
                    ->default(fn (Delivery $record) => $record->courier_id),
            ])
            ->action(fn (Delivery $record, array $data) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->assign($record, Courier::findOrFail($data['courier_id']), auth()->user()),
                'Livreur affecté : il doit maintenant accepter la course',
            ));
    }

    /** FaiChap enregistre la réponse donnée par le livreur au téléphone. */
    public static function confirmForCourier(bool $accept): Action
    {
        return Action::make($accept ? 'courierAccepts' : 'courierDeclines')
            ->label($accept ? 'Le livreur accepte' : 'Le livreur est indisponible')
            ->icon($accept ? 'heroicon-o-hand-thumb-up' : 'heroicon-o-hand-thumb-down')
            ->color($accept ? 'success' : 'danger')
            ->visible(fn (Delivery $record) => $record->courier_acceptance === CourierAcceptance::Proposee && $record->courier_id !== null)
            ->requiresConfirmation()
            ->action(fn (Delivery $record) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->respond($record, $accept, auth()->user()),
                $accept ? 'Course acceptée' : 'Course à réaffecter',
            ));
    }

    public static function depart(): Action
    {
        return Action::make('depart')
            ->label('Départ en livraison')->icon('heroicon-o-arrow-right-circle')->color('warning')
            ->visible(fn (Delivery $record) => in_array($record->status, [DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], true)
                && $record->courier_acceptance === CourierAcceptance::Acceptee)
            ->requiresConfirmation()
            ->action(fn (Delivery $record) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->depart($record, auth()->user()),
                'Le livreur est en route',
            ));
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('Confirmer la livraison')->icon('heroicon-o-check-badge')->color('success')
            ->visible(fn (Delivery $record) => $record->status === DeliveryStatus::EnLivraison)
            ->requiresConfirmation()
            ->modalDescription(fn (Delivery $record) => $record->amount_to_collect > 0
                ? sprintf('Le livreur doit avoir encaissé %s FCFA.', number_format($record->amount_to_collect, 0, ',', ' '))
                : 'Aucun montant à encaisser.')
            ->action(fn (Delivery $record) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->complete($record, auth()->user()),
                'Livraison terminée',
            ));
    }

    public static function reportIncident(): Action
    {
        return Action::make('incident')
            ->label('Signaler un incident')->icon('heroicon-o-exclamation-triangle')->color('gray')
            ->visible(fn (Delivery $record) => $record->status !== DeliveryStatus::Annulee)
            ->schema([
                Select::make('type')->label('Type')->options(IncidentType::class)->required(),
                Textarea::make('details')->label('Détails')->rows(3),
            ])
            ->action(fn (Delivery $record, array $data) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->reportIncident(
                    $record,
                    $data['type'] instanceof IncidentType ? $data['type'] : IncidentType::from($data['type']),
                    $data['details'] ?? null,
                    auth()->user(),
                ),
                'Incident enregistré',
            ));
    }

    public static function cancelManual(): Action
    {
        return Action::make('cancelManual')
            ->label('Annuler la course')->icon('heroicon-o-x-circle')->color('danger')
            ->visible(fn (Delivery $record) => $record->isManual()
                && in_array($record->status, [DeliveryStatus::AAffecter, DeliveryStatus::Affectee, DeliveryStatus::EnRecuperation], true))
            ->schema([Textarea::make('reason')->label('Motif')->required()])
            ->action(fn (Delivery $record, array $data) => RunsWorkflow::run(
                fn () => app(DeliveryWorkflow::class)->cancelManual($record, $data['reason'], auth()->user()),
                'Course annulée',
            ));
    }
}
