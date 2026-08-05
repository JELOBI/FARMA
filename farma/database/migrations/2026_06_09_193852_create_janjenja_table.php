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
        Schema::create('janjenja', function (Blueprint $table) {
            $table->id();
            $table->string('id_majka');
            $table->date('datum');
            $table->integer('broj_janjadi')->default(1);
            $table->integer('broj_mrtvih')->default(0);
            $table->string('napomena')->nullable();
            $table->timestamps();
            $table->index('id_majka');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('janjenja');
    }
};
