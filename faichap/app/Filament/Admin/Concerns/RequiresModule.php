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
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $user = auth()->user();

        if (! $user || ! $user->can(Roles::permission(static::$module))) {
            return Response::deny('Votre profil n’a pas accès à ce module.');
        }

        return parent::getAuthorizationResponse($action, $record);
    }
}
