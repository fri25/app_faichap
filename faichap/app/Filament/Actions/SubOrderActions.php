<?php

namespace App\Filament\Actions;

use App\Enums\SubOrderStatus;
use App\Models\SubOrder;
use App\Services\OrderWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Actions d'un restaurant sur sa sous-commande.
 * Utilisées dans l'espace partenaire et par FaiChap (commande prise au téléphone pour le restaurant).
 */
final class SubOrderActions
{
    public const REFUSAL_REASONS = [
        'Rupture de stock' => 'Rupture de stock',
        'Fermeture imprévue' => 'Fermeture imprévue',
        'Trop de commandes en cours' => 'Trop de commandes en cours',
        'Produit indisponible' => 'Produit indisponible',
        'Autre' => 'Autre (préciser)',
    ];

    /** @return list<Action> */
    public static function all(): array
    {
        return [self::accept(), self::startPreparation(), self::markReady(), self::refuse()];
    }

    public static function accept(): Action
    {
        return Action::make('accept')
            ->label('Accepter')->icon('heroicon-o-check')->color('success')
            ->visible(fn (SubOrder $record) => ! $record->isCancelled() && $record->status === SubOrderStatus::EnAttente)
            ->modalHeading(fn (SubOrder $record) => 'Accepter la commande '.$record->order->reference)
            ->modalSubmitActionLabel('Accepter')
            ->schema([
                TextInput::make('prep_minutes')->label('Temps de préparation')->suffix('min')
                    ->integer()->minValue(1)->maxValue(240)->required()
                    ->default(fn (SubOrder $record) => $record->partner->default_prep_minutes),
            ])
            ->action(fn (SubOrder $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->accept($record, (int) $data['prep_minutes'], auth()->user()),
                'Commande acceptée',
            ));
    }

    public static function startPreparation(): Action
    {
        return Action::make('startPreparation')
            ->label('Lancer la préparation')->icon('heroicon-o-fire')->color('warning')
            ->visible(fn (SubOrder $record) => ! $record->isCancelled() && $record->status === SubOrderStatus::Acceptee)
            ->action(fn (SubOrder $record) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->startPreparation($record, auth()->user()),
                'Préparation lancée',
            ));
    }

    public static function markReady(): Action
    {
        return Action::make('markReady')
            ->label('Prête')->icon('heroicon-o-shopping-bag')->color('success')
            ->visible(fn (SubOrder $record) => ! $record->isCancelled() && in_array($record->status, [SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation], true))
            ->requiresConfirmation()->modalHeading('Commande prête à être récupérée ?')->modalSubmitActionLabel('Oui, elle est prête')
            ->action(fn (SubOrder $record) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->markReady($record, auth()->user()),
                'Commande prête : le livreur est attendu',
            ));
    }

    public static function refuse(): Action
    {
        return Action::make('refuse')
            ->label('Refuser')->icon('heroicon-o-x-mark')->color('danger')
            ->visible(fn (SubOrder $record) => ! $record->isCancelled() && in_array($record->status, [SubOrderStatus::EnAttente, SubOrderStatus::Acceptee, SubOrderStatus::EnPreparation], true))
            ->modalHeading(fn (SubOrder $record) => 'Refuser la commande '.$record->order->reference)
            ->modalSubmitActionLabel('Refuser')
            ->modalDescription('FaiChap est alerté. Vos produits sont retirés de la commande du client.')
            ->schema([
                Select::make('reason')->label('Motif')->options(self::REFUSAL_REASONS)->required()->live(),
                Textarea::make('details')->label('Précisions')->rows(2)
                    ->required(fn ($get) => $get('reason') === 'Autre'),
            ])
            ->action(fn (SubOrder $record, array $data) => RunsWorkflow::run(
                fn () => app(OrderWorkflow::class)->refuse(
                    $record,
                    trim($data['reason'].(filled($data['details'] ?? null) ? ' — '.$data['details'] : '')),
                    auth()->user(),
                ),
                'Commande refusée',
            ));
    }
}
