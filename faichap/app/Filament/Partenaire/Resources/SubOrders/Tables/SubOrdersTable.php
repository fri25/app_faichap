<?php

namespace App\Filament\Partenaire\Resources\SubOrders\Tables;

use App\Enums\SubOrderStatus;
use App\Filament\Actions\SubOrderActions;
use App\Filament\Partenaire\Resources\SubOrders\SubOrderResource;
use App\Models\Setting;
use App\Models\SubOrder;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Livewire\Component;

/** Une carte par commande : lisible sur le téléphone du restaurant, boutons à portée de pouce. */
class SubOrdersTable
{
    public static function configure(Table $table): Table
    {
        // Les chiffres du tableau de bord suivent aussitôt.
        $refresh = fn (Component $livewire) => $livewire->dispatch('commandes-changees');

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['order', 'items', 'partner']))
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->contentGrid(['default' => 1, 'md' => 2, '2xl' => 3])
            ->columns([View::make('filament.partenaire.commande')])
            ->recordClasses(fn (SubOrder $record) => match (true) {
                $record->status !== SubOrderStatus::EnAttente || $record->isCancelled() => null,
                self::isLate($record) => 'commande-tard',
                default => 'commande-attend',
            })
            ->recordUrl(fn (SubOrder $record) => SubOrderResource::getUrl('view', ['record' => $record]))
            ->searchable(['order.reference'])
            ->searchPlaceholder('Numéro de commande')
            ->filters([SelectFilter::make('status')->label('Statut')->options(SubOrderStatus::class)])
            ->recordActions([
                SubOrderActions::accept()->button()->after($refresh),
                SubOrderActions::startPreparation()->button()->after($refresh),
                SubOrderActions::markReady()->button()->after($refresh),
                SubOrderActions::refuse()->after($refresh),
                ViewAction::make()->label('Détails')->color('gray')
                    ->url(fn (SubOrder $record) => SubOrderResource::getUrl('view', ['record' => $record])),
            ]);
    }

    /** Sans réponse depuis plus longtemps que le délai prévu : FaiChap est alerté (section 4.7). */
    public static function isLate(SubOrder $record): bool
    {
        return $record->status === SubOrderStatus::EnAttente
            && $record->created_at->lte(now()->subMinutes((int) Setting::get('partner_response_minutes', 10)));
    }
}
