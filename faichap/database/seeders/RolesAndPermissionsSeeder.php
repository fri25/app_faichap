<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Crée les 7 profils et les permissions par module (matrice de la maquette). */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(Roles::LABELS) as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (Roles::MODULES as $module => $roles) {
            $permission = Permission::findOrCreate(Roles::permission($module), 'web');
            // Le super administrateur a tous les droits via Gate::before ; on lui attribue quand même tout.
            $permission->syncRoles(array_merge([Roles::SUPER_ADMIN], $roles));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
