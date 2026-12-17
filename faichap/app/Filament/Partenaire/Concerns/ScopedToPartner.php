<?php

namespace App\Filament\Partenaire\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Un partenaire ne voit que ses propres données (section 3.1 : chaque restaurant ne voit que sa sous-commande). */
trait ScopedToPartner
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(
            static::getModel()::query()->qualifyColumn('partner_id'),
            auth()->user()?->partner_id ?? 0,
        );
    }
}
