<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/** Libellés à la française : « Commandes reçues », et non « Commandes Reçues » comme le fait Filament. */
trait FrenchLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
