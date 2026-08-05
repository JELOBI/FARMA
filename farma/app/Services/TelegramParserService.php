<?php

namespace App\Services;

class TelegramParserService
{
    /**
     * Pokušaj parsirati poruku kao shorthand komandu.
     *
     * Format A — Novo janje (status 6):
     *   S<staja> JANJE <interni_broj> <boja> <pol R|E> [otac] [napomena...]
     *   Primjeri:
     *     S1 JANJE 8 ZELENA R 068
     *     S3 JANJE 107 CRVENA E BA42-01479310
     *     S2 JANJE 55 ŽUTA R
     *
     * Format B — Sve ostale ovce (statusi 7–13):
     *   S<staja> <STATUS> <zadnjih_5_id> [otac – samo NAP/PLAN] [napomena...]
     *   Primjeri:
     *     S1 NAP 56313 068
     *     S2 PLAN 56420 BA42-01209865
     *     S3 SKART 56093
     *     S3 SKART 56093 noge slabe
     *     S1 MESO 56086
     *
     * @return array|null  Parsiran unos ili null ako format nije prepoznat
     */
    public function parse(string $text): ?array
    {
        $text = trim($text);

        // Mora počinjati s S<broj> <KRAT>
        if (!preg_match('/^[Ss](\d+)\s+(\S+)\s*(.*)$/s', $text, $m)) {
            return null;
        }

        $staja = (int) $m[1];
        $krat  = strtoupper(trim($m[2]));
        $rest  = trim($m[3]);

        // Pronađi status po skraćenici
        $statusId   = null;
        $statusInfo = null;
        foreach (config('telegram.statusi') as $id => $info) {
            if ($info['krat'] === $krat) {
                $statusId   = $id;
                $statusInfo = $info;
                break;
            }
        }

        if ($statusId === null) {
            return null;
        }

        // Razdvoji ostatak na tokene — osim napomene koja može imati razmake
        $parts = $rest !== '' ? preg_split('/\s+/', $rest, -1, PREG_SPLIT_NO_EMPTY) : [];

        $result = [
            'staja'        => $staja,
            'status_id'    => $statusId,
            'status_naziv' => $statusInfo['naziv'],
            'je_janje'     => $statusInfo['je_janje'],
            'treba_otac'   => $statusInfo['treba_otac'],
            'id_as_a_calve' => null,
            'zadnjih_5_id' => null,
            'gender'       => null,
            'fathers_id'   => null,
            'napomena'     => null,
        ];

        if ($statusInfo['je_janje']) {
            // Obavezan: interni_broj (cifra) + boja (tekst)
            if (count($parts) < 2) {
                return null;
            }

            $interniBroj = $parts[0];
            if (!ctype_digit($interniBroj)) {
                return null;
            }

            $boja = strtoupper($parts[1]);
            $result['id_as_a_calve'] = "{$interniBroj} {$boja}";

            $offset = 2;

            // Pol (opciono ali očekivano)
            if (isset($parts[$offset]) && in_array(strtoupper($parts[$offset]), ['R', 'E'], true)) {
                $result['gender'] = strtoupper($parts[$offset]);
                $offset++;
            }

            // Otac (opciono)
            if (isset($parts[$offset]) && $this->izgledaKaoOtac($parts[$offset])) {
                $result['fathers_id'] = $parts[$offset];
                $offset++;
            }

            // Ostatak = napomena
            if ($offset < count($parts)) {
                $result['napomena'] = implode(' ', array_slice($parts, $offset));
            }
        } else {
            // Obavezan: zadnjih_5_id
            if (count($parts) < 1) {
                return null;
            }

            $cips5 = $parts[0];
            if (!ctype_digit($cips5) || strlen($cips5) > 10) {
                return null;
            }
            $result['zadnjih_5_id'] = $cips5;

            $offset = 1;

            if ($statusInfo['treba_otac'] && isset($parts[$offset])) {
                $result['fathers_id'] = $parts[$offset];
                $offset++;
            }

            // Ostatak = napomena
            if ($offset < count($parts)) {
                $result['napomena'] = implode(' ', array_slice($parts, $offset));
            }
        }

        return $result;
    }

    /**
     * Provjeri da li vrijednost izgleda kao ID oca:
     * kratak interni broj (samo cifre) ili puni CIPS (BA42-XXXXXXXX).
     */
    public function izgledaKaoOtac(string $value): bool
    {
        return (bool) preg_match('/^(\d+|[A-Za-z]{2}\d{2}-\d{7,})$/', $value);
    }

    /**
     * Provjeri da li je unos valjano zadnjih 5 (ili više) cifara CIPS-a.
     */
    public function isValidCips5(string $value): bool
    {
        return ctype_digit($value) && strlen($value) >= 1 && strlen($value) <= 10;
    }
}
