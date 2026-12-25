<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nouveaux types « pâtisserie » et « boissons » : les partenaires déjà enregistrés comme restaurants
 * sont reclassés quand leur catégorie d'activité commence par l'un de ces mots. Le reste ne change pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('partners')->where('type', 'restaurant')->whereNotNull('category')->get(['id', 'category']) as $partner) {
            $category = Str::lower(Str::ascii($partner->category));
            $type = match (true) {
                Str::startsWith($category, ['patisserie', 'dessert', 'gateau', 'boulangerie']) => 'patisserie',
                Str::startsWith($category, ['jus', 'boisson']) => 'boissons',
                default => null,
            };

            if ($type) {
                DB::table('partners')->where('id', $partner->id)->update(['type' => $type]);
            }
        }
    }

    public function down(): void
    {
        DB::table('partners')->whereIn('type', ['patisserie', 'boissons'])->update(['type' => 'restaurant']);
    }
};
