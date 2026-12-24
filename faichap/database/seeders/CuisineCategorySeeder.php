<?php

namespace Database\Seeders;

use App\Models\CuisineCategory;
use Illuminate\Database\Seeder;

/** Catégories de l'accueil (maquette client) : modifiables ensuite dans l'admin. */
class CuisineCategorySeeder extends Seeder
{
    public const CATEGORIES = [
        ['local', 'Plats locaux', 'Dès 700 F', '🍲'],
        ['grill', 'Grillades & chawarma', 'Populaire', '🍢'],
        ['fast', 'Fast-food & burgers', 'En −25 min', '🍔'],
        ['pizza', 'Pizzas', 'Au four', '🍕'],
        ['petitdej', 'Petit-déjeuner', 'Dès 6 h 30', '🥐'],
        ['jus', 'Boissons & jus', 'Glacés', '🥤'],
        ['dessert', 'Desserts', 'Gourmand', '🍰'],
        ['courses', 'Courses & épicerie', 'Pratique', '🛒'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $i => [$slug, $name, $subtitle, $icon]) {
            CuisineCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'subtitle' => $subtitle, 'icon' => $icon, 'sort' => $i, 'is_active' => true]);
        }
    }
}
