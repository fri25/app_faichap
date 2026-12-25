<?php

namespace App\Support;

use App\Models\CuisineCategory;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Photos d'illustration de FaiChap (public/images/plats/web), utilisées tant que
 * le restaurant n'a pas envoyé sa propre photo. Le choix se fait sur le nom du plat ;
 * sans correspondance sûre, aucune photo n'est proposée (un visuel neutre s'affiche).
 */
final class DishPhoto
{
    /** Début du nom du plat (forme « slug ») → photo. */
    private const DISHES = [
        's?ch?awarma|shawarma' => 'schawarma',
        'pizza' => 'pizza',
        'frites?' => 'frite',
        'sandwich' => 'sandwich',
        'panini' => 'panini',
        'riz-au-gras|riz-gras' => 'riz',
        '(jus-de-)?bissap' => 'bissap',
        'amiwo|pate-rouge' => 'amiwo',
        'telibo|pate-noire' => 'telibo',
        'at+ieke|at+cheke' => 'atcheke-alloco',
        'at+assi|watche' => 'attassi',
        'akassa|com' => 'com',
        'piron' => 'piron',
        'al+oco' => 'alloco',
        'agouti' => 'agouti',
        'poissons?-braises?' => 'poisson-braise',
        'spaghettis?' => 'spaghetti',
        'degue' => 'degue',
        'cakes?|muffins?' => 'cake',
        'gateau-d-?anniversaire' => 'gateau',
        '(the|infusion)-(au-)?moringa|moringa' => 'cafe-moringa',
    ];

    /** Photos détourables en rond (vue de dessus), pour les assiettes des scènes 3D. */
    private const ROUND = ['riz', 'pizza', 'attassi', 'alloco', 'spaghetti', 'com', 'telibo'];

    /** Catégories de l'accueil → photo. */
    private const CATEGORIES = [
        'local' => 'attassi',
        'grill' => 'schawarma',
        'fast' => 'frite',
        'pizza' => 'pizza',
        'petitdej' => 'cafe-moringa',
        'jus' => 'bissap',
        'dessert' => 'cake',
        'courses' => 'colis',
    ];

    public static function forProduct(Product $product, bool $large = false): ?string
    {
        $photo = self::match($product);

        return $photo ? self::url($photo, $large) : null;
    }

    /** Photo ronde du plat pour les scènes 3D (null si le plat n'en a pas). */
    public static function roundFor(Product $product): ?string
    {
        $photo = self::match($product);

        return in_array($photo, self::ROUND, true) ? self::round($photo) : null;
    }

    /** Photo posée sur les assiettes 3D : celle du restaurant, sinon l'illustration du plat. */
    public static function plate(Product $product): ?string
    {
        $photo = $product->exists ? $product->getFirstMediaUrl('photo', 'thumb') : '';

        return $photo ?: (self::roundFor($product) ?? self::forProduct($product));
    }

    public static function round(string $photo): string
    {
        return '/images/plats/web/rond-'.$photo.'.webp';
    }

    private static function match(Product $product): ?string
    {
        $slug = Str::slug($product->name);

        foreach (self::DISHES as $pattern => $photo) {
            if (preg_match('/^(?:'.$pattern.')(?:-|$)/', $slug)) {
                return $photo;
            }
        }

        return null;
    }

    public static function forCategory(CuisineCategory $category): ?string
    {
        $photo = self::CATEGORIES[$category->slug] ?? null;

        return $photo ? self::url($photo) : null;
    }

    public static function url(string $photo, bool $large = false): string
    {
        return '/images/plats/web/'.$photo.($large ? '-800' : '-400').'.webp';
    }
}
