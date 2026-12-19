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
