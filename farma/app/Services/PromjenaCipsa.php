<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Promjena CIPS-a ovce (npr. janje dobije pravi broj umjesto privremenog).
 * CIPS je primarni ključ i veza u više tabela — sve se mijenja zajedno,
 * inače lijekovi, težine, janjenja, parenja i potomci "nestanu" sa kartona.
 */
final class PromjenaCipsa
{
    private const VEZE = [
        ['lijekovi_primjena', 'id_ovca'],
        ['mjerenja_tezine',   'id_ovca'],
        ['janjenja',          'id_majka'],
        ['premjestanja',      'id_ovca'],
        ['parenja',           'id_ovca'],
        ['skeniranja',        'id_ovca'],
        ['stala_unosi',       'majka_cips'],
        ['ovca_new',          'broj_majke'],
        ['ovca_new',          'broj_oca'],
    ];

    public static function promijeni(string $stari, string $novi): void
    {
        DB::transaction(function () use ($stari, $novi) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                foreach (self::VEZE as [$tabela, $kolona]) {
                    if (Schema::hasTable($tabela)) {
                        DB::table($tabela)->where($kolona, $stari)->update([$kolona => $novi]);
                    }
                }
                DB::table('ovca_new')->where('cips', $stari)->update(['cips' => $novi]);
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });
    }
}
