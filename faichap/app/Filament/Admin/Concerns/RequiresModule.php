<?php

namespace App\Filament\Admin\Concerns;

use App\Support\Roles;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Restreint une ressource admin aux profils autorisés sur son module
 * (matrice des permissions, App\Support\Roles::MODULES).
 * La ressource déclare : protected static string $module = 'commandes';
 */
trait RequiresModule
{
    /** @return list<string> autres modules dont les profils peuvent consulter la ressource, sans rien y modifier */
    protected static function readerModules(): array
    {
        return [];
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $user = auth()->user();

        $modules = [static::$module];
        if (in_array($action, ['viewAny', 'view'], true)) {
            $modules = [...$modules, ...static::readerModules()];
        }

        if (! $user || ! $user->canAny(array_map(Roles::permission(...), $modules))) {
            return Response::deny('Votre profil n’a pas accès à ce module.');
        }

        return parent::getAuthorizationResponse($action, $record);
    }
}
