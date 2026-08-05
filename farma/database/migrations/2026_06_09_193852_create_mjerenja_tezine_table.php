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
        Schema::create('mjerenja_tezine', function (Blueprint $table) {
            $table->id();
            $table->string('id_ovca');
            $table->date('datum');
            $table->float('tezina');
            $table->string('napomena')->nullable();
            $table->timestamps();
            $table->index('id_ovca');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mjerenja_tezine');
    }
};
