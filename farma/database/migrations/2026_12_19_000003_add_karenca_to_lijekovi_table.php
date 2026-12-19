<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Karenca = broj dana nakon tretmana u kojem se ovca ne smije klati / prodati
 * za meso, odnosno u kojem se mlijeko ne smije koristiti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lijekovi', function (Blueprint $table) {
            $table->unsignedInteger('karenca_meso_dana')->nullable()->after('interval_dana');
            $table->unsignedInteger('karenca_mlijeko_dana')->nullable()->after('karenca_meso_dana');
        });
    }

    public function down(): void
    {
        Schema::table('lijekovi', function (Blueprint $table) {
            $table->dropColumn(['karenca_meso_dana', 'karenca_mlijeko_dana']);
        });
    }
};
