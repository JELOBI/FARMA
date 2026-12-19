<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RFID kolona je bila INT (max ~2,1 milijarde), a elektronska ušna markica
 * (ISO 11784/11785, FDX-B) ima 15 cifara, npr. 070000012345678.
 * Mijenjamo u VARCHAR i dodajemo indeks za brzu pretragu skenerom.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Stari podaci imaju "nulte" datume (0000-00-00) koje MySQL u strict modu
        // ne prihvata pri ALTER TABLE — pretvori ih u NULL (nepoznat datum).
        $this->ocistiNulteDatume('ovca_new');

        // Stare "prazne" vrijednosti (0) nisu stvarni RFID brojevi
        DB::table('ovca_new')->where('RFID', 0)->update(['RFID' => null]);

        Schema::table('ovca_new', function (Blueprint $table) {
            $table->string('RFID', 32)->nullable()->change();
        });

        // Jedinstveni indeks samo ako u postojećim podacima nema duplikata;
        // u suprotnom običan indeks (jedinstvenost provjerava aplikacija).
        $imaDuplikata = DB::table('ovca_new')
            ->whereNotNull('RFID')
            ->select('RFID')
            ->groupBy('RFID')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        Schema::table('ovca_new', function (Blueprint $table) use ($imaDuplikata) {
            if ($imaDuplikata) {
                $table->index('RFID', 'ovca_new_rfid_index');
            } else {
                $table->unique('RFID', 'ovca_new_rfid_unique');
            }
        });
    }

    /**
     * Datumi tipa 0000-00-00 ili 2020-00-00 → NULL (kolone koje dozvoljavaju NULL),
     * odnosno trenutni datum/vrijeme (NOT NULL kolone, npr. created_at).
     */
    private function ocistiNulteDatume(string $tabela): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $kolone = collect(Schema::getColumns($tabela))
            ->filter(fn ($k) => in_array(strtolower($k['type_name']), ['date', 'datetime', 'timestamp'], true));

        if ($kolone->isEmpty()) {
            return;
        }

        // Strict mod bi odbio i samo čitanje/poređenje nultih datuma — privremeno ga isključi
        $staraPostavka = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        DB::statement("SET SESSION sql_mode = ''");

        try {
            foreach ($kolone as $k) {
                $kol   = '`' . str_replace('`', '', $k['name']) . '`';
                $nova  = $k['nullable']
                    ? 'NULL'
                    : (strtolower($k['type_name']) === 'date' ? 'CURRENT_DATE' : 'CURRENT_TIMESTAMP');

                DB::statement(
                    "UPDATE `{$tabela}` SET {$kol} = {$nova}
                     WHERE {$kol} IS NOT NULL
                       AND SUBSTRING(CAST({$kol} AS CHAR), 1, 10) REGEXP '^0000-|-00-|-00$'"
                );
            }
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$staraPostavka]);
        }
    }

    public function down(): void
    {
        // Namjerno ne vraćamo kolonu u INT — 15-cifreni brojevi bi se izgubili.
        Schema::table('ovca_new', function (Blueprint $table) {
            $indexi = collect(Schema::getIndexes('ovca_new'))->pluck('name');
            if ($indexi->contains('ovca_new_rfid_unique')) {
                $table->dropUnique('ovca_new_rfid_unique');
            }
            if ($indexi->contains('ovca_new_rfid_index')) {
                $table->dropIndex('ovca_new_rfid_index');
            }
        });
    }
};
