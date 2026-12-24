<?php

namespace App\Filament\Admin\Resources\Products\Schemas;

use App\Enums\ProductStatus;
use App\Filament\Forms\ImageUploads;
use App\Models\ProductCategory;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema, bool $withPartner = true): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Produit')->columnSpan(2)->columns(2)->schema([
                Select::make('partner_id')->label('Partenaire')->relationship('partner', 'name')
                    ->searchable()->preload()->required()->live()->visible($withPartner),
                Select::make('product_category_id')->label('Rubrique')
                    ->relationship('category', 'name', fn ($query, Get $get, $livewire) => $query->where(
                        'partner_id',
                        $withPartner ? $get('partner_id') : $livewire->getOwnerRecord()->getKey(),
                    ))
                    ->createOptionForm([TextInput::make('name')->label('Nom de la rubrique')->required()])
                    ->createOptionUsing(function (array $data, Get $get, $livewire) use ($withPartner) {
                        $partnerId = $withPartner ? $get('partner_id') : $livewire->getOwnerRecord()->getKey();

                        return ProductCategory::create(['partner_id' => $partnerId, 'name' => $data['name']])->getKey();
                    }),
                TextInput::make('name')->label('Nom')->required()->columnSpanFull(),
                Select::make('cuisine_category_id')->label('Catégorie de l’accueil')
                    ->relationship('cuisineCategory', 'name')->preload()
                    ->helperText('« Que voulez-vous manger aujourd’hui ? »'),
                Textarea::make('description')->label('Description')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Disponibilité')->columnSpan(1)->schema([
                Select::make('status')->label('Statut')->options(ProductStatus::class)->required()->default(ProductStatus::Disponible)->live(),
                DateTimePicker::make('unavailable_until')->label('Indisponible jusqu’au')
                    ->visible(fn (Get $get) => $get('status') === ProductStatus::Indisponible || $get('status') === 'indisponible'),
            ]),
            Section::make('Photo')->columnSpanFull()->schema([ImageUploads::productPhoto()]),
            Section::make('Prix')
                ->description('Prix habituel (boutique) → prix partenaire négocié → prix public FaiChap. Chaque modification est historisée.')
                ->columnSpanFull()->columns(4)->schema([
                    TextInput::make('usual_price')->label('Prix habituel')->suffix('FCFA')->required()->integer()->minValue(0),
                    TextInput::make('partner_price')->label('Prix partenaire')->suffix('FCFA')->required()->integer()->minValue(0)->live(onBlur: true),
                    TextInput::make('public_price')->label('Prix public')->suffix('FCFA')->required()->integer()->minValue(0)->live(onBlur: true)
                        ->gte('partner_price'),
                    TextInput::make('margin_preview')->label('Marge FaiChap')->suffix('FCFA')->disabled()->dehydrated(false)
                        ->placeholder(fn (Get $get) => (string) max(0, (int) $get('public_price') - (int) $get('partner_price'))),
                    TextInput::make('compare_at_price')->label('Ancien prix (barré)')->suffix('FCFA')->integer()->nullable()
                        ->gt('public_price')
                        ->helperText('Facultatif : fait apparaître le produit dans « Les meilleurs deals ».'),
                    TextInput::make('proposed_partner_price')->label('Prix proposé par le partenaire')->suffix('FCFA')->disabled()
                        ->visible(fn ($record) => $record?->proposed_partner_price !== null),
                ]),
        ]);
    }
}
