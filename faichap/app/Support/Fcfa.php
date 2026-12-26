<?php

namespace App\Support;

/** Montants en francs CFA : « 12 500 F » (espaces insécables, jamais de centimes). */
final class Fcfa
{
    public static function format(int|string|null $amount): string
    {
        return number_format((int) $amount, 0, ',', "\u{202F}")."\u{00A0}F";
    }
}
