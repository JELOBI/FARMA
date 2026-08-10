<?php

namespace App\Services;

class FarmEntryParser
{
    /**
     * Šifrarnik statusa - mora odgovarati ID-evima iz klijentovog softvera.
     */
    public const STATUS_MAP = [
        'JANJE' => ['id' => 6, 'naziv' => 'Janje', 'is_new_lamb' => true, 'requires_father' => true],
        'NAP' => ['id' => 7, 'naziv' => 'Naparene', 'is_new_lamb' => false, 'requires_father' => true],
        'PLAN' => ['id' => 8, 'naziv' => 'Plan parenja', 'is_new_lamb' => false, 'requires_father' => true],
        'SKART' => ['id' => 9, 'naziv' => 'Škart ovce', 'is_new_lamb' => false, 'requires_father' => false],
        'AKIKE' => ['id' => 10, 'naziv' => '3mth-akike', 'is_new_lamb' => false, 'requires_father' => false],
        'MESO' => ['id' => 11, 'naziv' => '3mth-meso', 'is_new_lamb' => false, 'requires_father' => false],
        'KURBANI' => ['id' => 12, 'naziv' => '3mth-kurbani', 'is_new_lamb' => false, 'requires_father' => false],
        'RASPLOD' => ['id' => 13, 'naziv' => '3mth-rasplod', 'is_new_lamb' => false, 'requires_father' => false],
        'MRTVO' => ['id' => 14, 'naziv' => 'Mrtva', 'is_new_lamb' => false, 'requires_father' => false],
    ];

    public static function describe(array $data): string
    {
        $lines = [];
        $lines[] = "Staja: {$data['staja']}";
        $lines[] = "Status: {$data['status_naziv']}";

        if ($data['id_as_a_calve']) {
            $lines[] = "Oznaka (privremena): {$data['id_as_a_calve']}";
            $lines[] = 'Pol: ' . ($data['gender'] === 'R' ? 'Žensko' : 'Mušlo (ovan)');
        }
        if ($data['zadnjih_5_brojeva_id']) {
            $lines[] = "Broj ovce: {$data['zadnjih_5_brojeva_id']}";
        }
        if ($data['fathers_id']) {
            $lines[] = "Otac: {$data['fathers_id']}";
        }
        if (!empty($data['mothers_id'])) {
            $lines[] = "Majka: {$data['mothers_id']}";
        }
        if ($data['napomena']) {
            $lines[] = "Napomena: {$data['napomena']}";
        }

        return implode("\n", $lines);
    }
}