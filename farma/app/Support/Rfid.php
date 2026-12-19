<?php

namespace App\Support;

/**
 * Pomoćne funkcije za brojeve elektronskih ušnih markica (ISO 11784/11785, FDX-B).
 *
 * Čitač (npr. Agrident/Allflex AWR250 u Bluetooth HID načinu) "otkuca" broj
 * kao tastatura. Zavisno od podešavanja čitača broj može stići kao:
 *   982000123456789
 *   982 000123456789
 *   982-000123456789
 * pa ga svodimo na same cifre.
 */
final class Rfid
{
    /** Minimalna i maksimalna dužina koju prihvatamo kao RFID (ISO broj ima 15 cifara). */
    public const MIN_DUZINA = 10;
    public const MAX_DUZINA = 16;

    /**
     * Vraća samo cifre iz skeniranog/ukucanog teksta, ili null ako cifara nema.
     */
    public static function normalizuj(?string $sirovo): ?string
    {
        if ($sirovo === null) {
            return null;
        }

        $cifre = preg_replace('/\D+/', '', $sirovo);

        return $cifre === '' ? null : $cifre;
    }

    /**
     * Da li uneseni tekst izgleda kao RFID broj (samo cifre/razmaci/crtice,
     * dovoljno dug). Kratki unosi (npr. zadnjih 5 cifara CIPS-a) nisu RFID.
     */
    public static function izgledaKaoRfid(?string $sirovo): bool
    {
        if ($sirovo === null || preg_match('/[^\d\s\-\.]/', trim($sirovo))) {
            return false;
        }

        $duzina = strlen(self::normalizuj($sirovo) ?? '');

        return $duzina >= self::MIN_DUZINA && $duzina <= self::MAX_DUZINA;
    }

    /**
     * Čitljiv prikaz: 982000123456789 → "982 000123456789".
     */
    public static function formatiraj(?string $rfid): string
    {
        if (!$rfid) {
            return '';
        }

        return strlen($rfid) === 15
            ? substr($rfid, 0, 3) . ' ' . substr($rfid, 3)
            : $rfid;
    }
}
