<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Težina uginule životinje (kg). Namjerno nije u mjerenja_tezine,
 * da ne utiče na izvještaj o prirastu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->decimal('tezina_uginuca', 6, 2)->nullable()->after('uzrok_uginuca')->comment('kg');
        });
    }

    public function down(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->dropColumn('tezina_uginuca');
        });
    }
};
