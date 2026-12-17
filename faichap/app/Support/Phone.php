<?php

namespace App\Support;

/**
 * Normalisation des numéros béninois.
 * Depuis 2024, les numéros mobiles comptent 10 chiffres et commencent par 01.
 */
final class Phone
{
    /** Garde uniquement les chiffres, sans indicatif : « 01 92 92 92 02 » → « 0192929202 ». */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00229')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '229') && strlen($digits) > 10) {
            $digits = substr($digits, 3);
        }

        return $digits;
    }

    /** Format E.164 sans « + » attendu par l'API WhatsApp : « 2290192929202 ». */
    public static function toInternational(string $phone): string
    {
        return '229'.self::normalize($phone);
    }

    /** Affichage lisible : « 01 92 92 92 02 ». */
    public static function format(string $phone): string
    {
        $n = self::normalize($phone);

        return trim(chunk_split($n, 2, ' '));
    }
}
