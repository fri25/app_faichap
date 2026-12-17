<?php

namespace App\Filament\Admin\Resources\PartnerSettlements\Schemas;

use App\Enums\SettlementMethod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerSettlementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Reversement à un partenaire')
                ->description('FaiChap encaisse la totalité des paiements ; les reversements sont enregistrés ici, sans transfert automatique en phase 1.')
                ->columns(2)->schema([
                    Select::make('partner_id')->label('Partenaire')->relationship('partner', 'name')->searchable()->preload()->required(),
                    TextInput::make('amount')->label('Montant')->suffix('FCFA')->required()->integer()->minValue(1),
                    Select::make('method')->label('Mode de règlement')->options(SettlementMethod::class)->required(),
                    TextInput::make('reference')->label('Référence de transaction ou n° de reçu'),
                    DatePicker::make('period_from')->label('Période du'),
                    DatePicker::make('period_to')->label('au')->afterOrEqual('period_from'),
                    DateTimePicker::make('paid_at')->label('Payé le')->required()->default(now()),
                    Textarea::make('note')->label('Note')->rows(2)->columnSpanFull(),
                    Hidden::make('recorded_by')->default(fn () => auth()->id()),
                ]),
        ]);
    }
}
