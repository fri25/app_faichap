<?php

namespace App\Filament\Admin\Resources\FlashSales\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class FlashSaleForm
{
    public static function configure(Schema $schema): Schema
    {
        $product = fn (Get $get) => Product::find($get('product_id'));

        return $schema->components([
            Section::make('Vente flash')
                ->description('Le restaurant reste payé à son prix partenaire : la réduction est financée par FaiChap.')
                ->columns(2)->schema([
                    Select::make('product_id')->label('Produit')->required()->searchable()->live()
                        ->relationship('product', 'name', fn ($query) => $query->where('status', '!=', 'masque')->with('partner'))
                        ->getOptionLabelFromRecordUsing(fn (Product $p) => "{$p->name} — {$p->partner->name} (".number_format($p->public_price, 0, ',', ' ').' F)'),
                    Placeholder::make('prices')->label('Prix du produit')
                        ->content(fn (Get $get) => ($p = $product($get))
                            ? sprintf('Public : %s F · partenaire : %s F', number_format($p->public_price, 0, ',', ' '), number_format($p->partner_price, 0, ',', ' '))
                            : '—'),
                    TextInput::make('flash_price')->label('Prix flash')->suffix('FCFA')->integer()->minValue(1)->required()
                        ->rule(fn (Get $get) => function (string $attribute, $value, $fail) use ($product, $get) {
                            $p = $product($get);
                            if ($p && (int) $value >= $p->public_price) {
                                $fail('Le prix flash doit être inférieur au prix public ('.$p->public_price.' F).');
                            }
                        })
                        ->helperText(fn (Get $get) => ($p = $product($get)) && (int) $get('flash_price') > 0 && (int) $get('flash_price') < $p->partner_price
                            ? '⚠ Sous le prix partenaire : FaiChap perd '.number_format(($p->partner_price - (int) $get('flash_price')), 0, ',', ' ').' F par unité.'
                            : null),
                    TextInput::make('stock')->label('Stock flash')->integer()->minValue(1)->required()
                        ->helperText(fn ($record) => $record ? "Déjà réservés : {$record->sold}" : null),
                    DateTimePicker::make('starts_at')->label('Début')->required()->default(now())->seconds(false),
                    DateTimePicker::make('ends_at')->label('Fin')->required()->after('starts_at')->default(now()->addHours(3))->seconds(false),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                    Hidden::make('created_by')->default(fn () => auth()->id()),
                ]),
        ]);
    }
}
