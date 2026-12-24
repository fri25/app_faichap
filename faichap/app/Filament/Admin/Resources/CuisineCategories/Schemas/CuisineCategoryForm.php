<?php

namespace App\Filament\Admin\Resources\CuisineCategories\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CuisineCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Catégorie')->columnSpan(2)->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required()->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                TextInput::make('slug')->label('Identifiant')->required()->unique(ignoreRecord: true),
                TextInput::make('subtitle')->label('Sous-titre')->placeholder('Ex. Dès 700 F, Populaire, En −25 min'),
                TextInput::make('icon')->label('Icône (emoji)')->maxLength(16)->placeholder('🍲')
                    ->helperText('Affichée tant qu’aucune image n’est envoyée.'),
                TextInput::make('sort')->label('Ordre')->integer()->default(0),
                Toggle::make('is_active')->label('Affichée sur l’accueil')->default(true)->inline(false),
            ]),
            Section::make('Image')->columnSpan(1)->schema([
                SpatieMediaLibraryFileUpload::make('image')->hiddenLabel()->collection('image')
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4 * 1024)
                    ->imageEditor()->imageCropAspectRatio('1:1')->automaticallyCropImagesToAspectRatio()
                    ->automaticallyResizeImagesToWidth('480')
                    ->helperText('Carrée, affichée dans un cercle.'),
            ]),
        ]);
    }
}
