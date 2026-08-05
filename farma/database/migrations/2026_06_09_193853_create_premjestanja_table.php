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
        Schema::create('premjestanja', function (Blueprint $table) {
            $table->id();
            $table->string('id_ovca');
            $table->date('datum');
            $table->unsignedInteger('stara_stala')->nullable();
            $table->unsignedInteger('nova_stala')->nullable();
            $table->unsignedInteger('stari_tor')->nullable();
            $table->unsignedInteger('novi_tor')->nullable();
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
        Schema::dropIfExists('premjestanja');
    }
};
