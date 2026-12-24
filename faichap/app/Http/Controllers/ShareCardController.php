<?php

namespace App\Http\Controllers;

use App\Enums\PartnerStatus;
use App\Enums\ProductStatus;
use App\Models\Partner;
use App\Models\Product;
use App\Services\ShareCardGenerator;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Sert la carte de partage 9:16 d'un produit (affichage, aperçu Open Graph ou téléchargement). */
class ShareCardController extends Controller
{
    public function __invoke(Request $request, Partner $partner, Product $product, ShareCardGenerator $cards): BinaryFileResponse
    {
        abort_unless($partner->status === PartnerStatus::Actif && $product->status !== ProductStatus::Masque, 404);

        $path = $cards->path($product);
        $headers = [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => '"'.$cards->fingerprint($product).'"',
        ];

        if ($request->boolean('telecharger')) {
            return response()->download($path, "faichap-{$partner->slug}-{$product->slug}.jpg", $headers);
        }

        return response()->file($path, $headers);
    }
}
