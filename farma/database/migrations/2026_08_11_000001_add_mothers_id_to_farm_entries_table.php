<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolona je negdje dodana ručno, bez zapisa u tabeli migrations —
        // ne pokušavaj je dodati ponovo (inače migrate pada i blokira nove migracije).
        if (Schema::hasColumn('farm_entries', 'mothers_id')) {
            return;
        }

        Schema::table('farm_entries', function (Blueprint $table) {
            $table->string('mothers_id', 20)->nullable()->after('fathers_id');
        });
    }

    public function down(): void
    {
        Schema::table('farm_entries', function (Blueprint $table) {
            $table->dropColumn('mothers_id');
        });
    }
};