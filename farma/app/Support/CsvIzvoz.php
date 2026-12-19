<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV koji se ispravno otvara u Excelu (lokalne postavke BiH/HR/SR):
 * UTF-8 sa BOM-om (č, ć, ž, š, đ) i tačka-zarez kao separator.
 */
final class CsvIzvoz
{
    /**
     * @param string   $imeFajla  bez ekstenzije
     * @param string[] $zaglavlje
     * @param iterable $redovi    svaki red je niz vrijednosti
     */
    public static function odgovor(string $imeFajla, array $zaglavlje, iterable $redovi): StreamedResponse
    {
        $ime = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $imeFajla) . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($zaglavlje, $redovi) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $zaglavlje, ';', '"', '');
            foreach ($redovi as $red) {
                fputcsv($out, array_map([self::class, 'vrijednost'], (array) $red), ';', '"', '');
            }
            fclose($out);
        }, $ime, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function vrijednost($v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('d.m.Y');
        }
        if (is_float($v)) {
            return str_replace('.', ',', (string) round($v, 2)); // decimalni zarez za Excel
        }
        if (is_bool($v)) {
            return $v ? 'Da' : 'Ne';
        }

        $s = (string) $v;

        // Dugi brojevi (RFID, CIPS) i brojevi sa vodećom nulom: Excel bi ih pretvorio
        // u 7,0E+13 ili izgubio nulu — zapisujemo ih kao tekstualnu formulu ="..."
        if (preg_match('/^\d+$/', $s) && (strlen($s) >= 12 || ($s[0] === '0' && strlen($s) > 1))) {
            return '="' . $s . '"';
        }

        // Spriječi da Excel tretira vrijednost kao formulu
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && !is_numeric($s)) {
            $s = "'" . $s;
        }

        return $s;
    }
}
