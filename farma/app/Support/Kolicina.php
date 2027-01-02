<?php

namespace App\Support;

/** Unos i prikaz količina hrane (decimalni zarez, kg i tone). */
final class Kolicina
{
    /** "12,5" i "1.250,5" → broj; null ako je neispravno ili dvosmisleno ("1.500"). */
    public static function procitaj(mixed $v): ?float
    {
        $s = str_replace([' ', "\u{00A0}"], '', is_scalar($v) ? (string) $v : '');

        if (preg_match('/^\d{1,3}(\.\d{3})+,\d+$/', $s)) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            return null;
        }
        $s = str_replace(',', '.', $s);

        return preg_match('/^\d{1,9}(\.\d+)?$/', $s) ? (float) $s : null;
    }

    /** 1234.5 → "1.234,5" (bez suvišnih nula). */
    public static function broj(float $v, int $decimala = 2): string
    {
        $s = number_format($v, $decimala, ',', '.');
        $s = str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;

        return $s === '-0' ? '0' : $s;
    }

    /** Vrijednost za polje forme: bez tačaka za hiljade. */
    public static function zaPolje(float $v): string
    {
        return str_replace('.', '', self::broj($v));
    }

    /** Od jedne tone naviše u tonama, inače u kilogramima. */
    public static function tekst(float $kg): string
    {
        return abs($kg) >= 1000 ? self::broj($kg / 1000) . ' t' : self::broj($kg) . ' kg';
    }
}
