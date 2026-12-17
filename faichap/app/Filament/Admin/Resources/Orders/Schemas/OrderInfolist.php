<?php

namespace App\Filament\Admin\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $fcfa = fn ($state) => number_format((int) $state, 0, ',', ' ').' FCFA';

        return $schema->columns(3)->components([
            Section::make('Commande')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('reference')->label('Référence')->weight('bold'),
                TextEntry::make('status')->label('Statut')->badge(),
                TextEntry::make('source')->label('Canal')->badge(),
                TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i'),
                TextEntry::make('confirmed_at')->label('Confirmée le')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('delivered_at')->label('Livrée le')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('cancel_reason')->label('Motif d’annulation')->columnSpanFull()
                    ->visible(fn (Order $o) => filled($o->cancel_reason))->color('danger'),
            ]),
            Section::make('Client')->columnSpan(1)->schema([
                TextEntry::make('customer_name')->label('Nom'),
                TextEntry::make('customer_phone')->label('Téléphone'),
                TextEntry::make('zone_name')->label('Quartier'),
                TextEntry::make('landmark')->label('Repère')->placeholder('—'),
                TextEntry::make('address_details')->label('Indication')->placeholder('—'),
                TextEntry::make('delivery_instructions')->label('Instructions')->placeholder('—'),
            ]),
            Section::make('Sous-commandes par restaurant')->columnSpan(2)->schema([
                RepeatableEntry::make('subOrders')->hiddenLabel()->schema([
                    TextEntry::make('partner.name')->label('Restaurant')->weight('bold'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('prep_minutes')->label('Préparation')->suffix(' min')->placeholder('—'),
                    TextEntry::make('refusal_reason')->label('Motif de refus')->placeholder('—'),
                    RepeatableEntry::make('items')->label('Produits')->columnSpanFull()->table([
                        TableColumn::make('Produit'),
                        TableColumn::make('Qté'),
                        TableColumn::make('Prix partenaire'),
                        TableColumn::make('Prix public'),
                        TableColumn::make('Note'),
                    ])->schema([
                        TextEntry::make('product_name'),
                        TextEntry::make('quantity'),
                        TextEntry::make('partner_price')->formatStateUsing($fcfa),
                        TextEntry::make('public_price')->formatStateUsing($fcfa),
                        TextEntry::make('note')->placeholder('—'),
                    ]),
                ])->columns(4),
            ]),
            Section::make('Montants (figés)')->columnSpan(1)->schema([
                TextEntry::make('products_total')->label('Produits')->formatStateUsing($fcfa),
                TextEntry::make('delivery_fee')->label('Frais de livraison calculés')->formatStateUsing($fcfa),
                TextEntry::make('delivery_fee_adjustment')->label('Ajustement admin')->formatStateUsing($fcfa),
                TextEntry::make('discount_products')->label('Remise produits')->formatStateUsing($fcfa),
                TextEntry::make('total')->label('Total')->formatStateUsing($fcfa)->weight('bold')->size('lg'),
                TextEntry::make('margin')->label('Marge FaiChap')
                    ->state(fn (Order $o) => $o->items->sum(fn ($i) => $i->margin * $i->quantity) - $o->discount_products)
                    ->formatStateUsing($fcfa),
                TextEntry::make('payment_method')->label('Moyen de paiement'),
                TextEntry::make('payment_status')->label('Paiement')->badge(),
            ]),
            Section::make('Course')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('delivery.reference')->label('Course')->placeholder('—'),
                TextEntry::make('delivery.status')->label('Statut')->badge(),
                TextEntry::make('delivery.courier.user.name')->label('Livreur')->placeholder('Non affecté'),
                TextEntry::make('delivery.courier_acceptance')->label('Réponse du livreur')->badge()->placeholder('—'),
                TextEntry::make('trackingLink.url')->label('Lien de suivi')->copyable()->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }
}
