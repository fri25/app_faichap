<?php

namespace App\Filament\Admin\Concerns;

use App\Support\Roles;

/** Widgets du tableau de bord : chaque profil ne voit que ses modules (App\Support\Roles::MODULES). */
trait ForModule
{
    protected static function allowed(string ...$modules): bool
    {
        return collect($modules)->contains(fn (string $module) => auth()->user()?->can(Roles::permission($module)) ?? false);
    }
}
