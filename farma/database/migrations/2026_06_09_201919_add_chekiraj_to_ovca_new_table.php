<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->tinyInteger('chekiraj')->default(0)->after('RFID')
                  ->comment('0=nije provjerena, 1=u štali, 2=nije u štali');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->dropColumn('chekiraj');
        });
    }
};
