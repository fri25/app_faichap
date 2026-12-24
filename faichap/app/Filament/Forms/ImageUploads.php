<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

/**
 * Champs d'envoi d'images (Spatie Media Library), communs à l'admin et à l'espace partenaire.
 * Les images sont recadrées et redimensionnées dans le navigateur AVANT l'envoi :
 * une photo de téléphone de plusieurs Mo devient quelques centaines de Ko (connexions lentes).
 * Le serveur produit ensuite les versions WebP affichées sur le site.
 */
final class ImageUploads
{
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Photo d'un plat : carrée (vitrine, carte de partage 9:16). */
    public static function productPhoto(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('photo')
            ->label('Photo du plat')
            ->collection('photo')
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->maxSize(8 * 1024)
            ->imageEditor()
            ->imageEditorAspectRatios(['1:1'])
            ->imageCropAspectRatio('1:1')
            ->automaticallyCropImagesToAspectRatio()
            ->automaticallyResizeImagesToWidth('1200')
            ->helperText('Format carré, bien éclairée, le plat au centre. JPEG, PNG ou WebP, 8 Mo maximum.');
    }

    /** Logo du partenaire : carré. */
    public static function partnerLogo(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('logo')
            ->label('Logo')
            ->collection('logo')
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->maxSize(4 * 1024)
            ->imageEditor()
            ->imageEditorAspectRatios(['1:1'])
            ->imageCropAspectRatio('1:1')
            ->automaticallyCropImagesToAspectRatio()
            ->automaticallyResizeImagesToWidth('512')
            ->avatar()
            ->helperText('Carré, fond uni de préférence.');
    }

    /** Photo de couverture de la vitrine : bandeau 12:5. */
    public static function partnerCover(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('cover')
            ->label('Photo de couverture')
            ->collection('cover')
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->maxSize(8 * 1024)
            ->imageEditor()
            ->imageEditorAspectRatios(['12:5'])
            ->imageCropAspectRatio('12:5')
            ->automaticallyCropImagesToAspectRatio()
            ->automaticallyResizeImagesToWidth('1600')
            ->helperText('Bandeau horizontal (environ 1600 × 670), affiché en haut de la vitrine.');
    }
}
