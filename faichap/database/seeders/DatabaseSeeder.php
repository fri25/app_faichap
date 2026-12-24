<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PlatformSeeder::class,
            CuisineCategorySeeder::class,
        ]);

        // Données fictives uniquement hors production.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
