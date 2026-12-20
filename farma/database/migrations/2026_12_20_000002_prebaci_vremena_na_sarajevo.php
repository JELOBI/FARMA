<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aplikacija je radila po UTC vremenu, a ovca_new.created_at je upisivao MySQL po vremenu servera.
 * Od sada je zona aplikacije Europe/Sarajevo (config/app.php) i sva vremena upisuje PHP.
 * Ova migracija jednom pomjeri već upisana vremena tako da i ona budu po sarajevskom vremenu:
 *  - vremena koja je upisao Laravel (UTC)           → + pomak Sarajeva
 *  - ovca_new.created_at koje je upisao MySQL server → + (pomak Sarajeva − pomak servera)
 */
return new class extends Migration
{
    /** Tabele i kolone koje puni Laravel (bile su po UTC). */
    private const LARAVEL = [
        'users'           => ['email_verified_at', 'created_at', 'updated_at'],
        'farm_entries'    => ['exported_at', 'created_at', 'updated_at'],
        'telegram_sesije' => ['created_at', 'updated_at'],
        'telegram_unosi'  => ['created_at', 'updated_at'],
        'janjenja'        => ['created_at', 'updated_at'],
        'mjerenja_tezine' => ['created_at', 'updated_at'],
        'parenja'         => ['created_at', 'updated_at'],
        'premjestanja'    => ['created_at', 'updated_at'],
        'skeniranja'      => ['ponisteno_at', 'created_at', 'updated_at'],
        'stala_unosi'     => ['ponisteno_at', 'created_at', 'updated_at'],
        'ovca_new'        => ['updated_at', 'izlazak_uneseno_at'],
    ];

    public function up(): void
    {
        $this->pomjeri(1);
    }

    public function down(): void
    {
        $this->pomjeri(-1);
    }

    private function pomjeri(int $smjer): void
    {
        $sarajevo = (int) now('Europe/Sarajevo')->utcOffset();
        $server   = (int) DB::selectOne('SELECT TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), NOW()) AS m')->m;
        $server   = (int) (round($server / 15) * 15);

        foreach (self::LARAVEL as $tabela => $kolone) {
            if (!Schema::hasTable($tabela)) {
                continue;
            }

            $pomaci = [];
            foreach ($kolone as $k) {
                if (Schema::hasColumn($tabela, $k)) {
                    $pomaci[$k] = $sarajevo;
                }
            }
            if ($tabela === 'ovca_new' && Schema::hasColumn('ovca_new', 'created_at')) {
                $pomaci['created_at'] = $sarajevo - $server;
            }

            $this->azuriraj($tabela, $pomaci, $smjer);
        }
    }

    /**
     * Jedan UPDATE po tabeli: sve kolone se postave izričito, pa
     * "ON UPDATE CURRENT_TIMESTAMP" (ako postoji) ne pregazi updated_at.
     */
    private function azuriraj(string $tabela, array $pomaci, int $smjer): void
    {
        $pomaci = array_filter($pomaci);
        if (!$pomaci) {
            return;
        }

        $set = [];
        foreach ($pomaci as $kolona => $minuta) {
            $set[] = sprintf('`%1$s` = `%1$s` + INTERVAL %2$d MINUTE', $kolona, $smjer * $minuta);
        }
        // Kolone koje se ne pomjeraju, a imaju ON UPDATE, zadrže vrijednost
        if (Schema::hasColumn($tabela, 'updated_at') && !isset($pomaci['updated_at'])) {
            $set[] = '`updated_at` = `updated_at`';
        }

        DB::statement('UPDATE `' . $tabela . '` SET ' . implode(', ', $set));
    }
};
