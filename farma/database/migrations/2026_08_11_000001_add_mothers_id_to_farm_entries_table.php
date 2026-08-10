<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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