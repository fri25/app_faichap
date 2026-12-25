<?php

namespace App\Support;

/** Ciel des scènes 3D : jour, crépuscule ou nuit, selon l'heure de Natitingou. */
final class Sky
{
    public static function moment(): string
    {
        $now = now('Africa/Porto-Novo');
        $hour = $now->hour + $now->minute / 60;

        return match (true) {
            $hour >= 7 && $hour < 17.5 => 'jour',
            $hour >= 6 && $hour < 19.25 => 'crepuscule',
            default => 'nuit',
        };
    }
}
