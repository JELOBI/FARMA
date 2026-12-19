<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izlazak iz stada: umjesto samo "uginuće = 1" bilježimo datum i razlog
 * (uginuće, prodaja, klanje, ostalo). Kolona `uginuce` ostaje kao oznaka
 * "nije više u stadu" radi kompatibilnosti sa postojećim ekranima.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->date('datum_izlaska')->nullable()->after('uginuce');
            $table->string('razlog_izlaska', 20)->nullable()->after('datum_izlaska')
                  ->comment('uginuce | prodaja | klanje | ostalo');
            $table->string('napomena_izlaska', 255)->nullable()->after('razlog_izlaska');
        });

        // Postojeće uginule ovce dobijaju razlog "uginuce" (datum nije poznat)
        DB::table('ovca_new')->where('uginuce', 1)->update(['razlog_izlaska' => 'uginuce']);
    }

    public function down(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->dropColumn(['datum_izlaska', 'razlog_izlaska', 'napomena_izlaska']);
        });
    }
};
