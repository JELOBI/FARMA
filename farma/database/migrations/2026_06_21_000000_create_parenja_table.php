<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parenja', function (Blueprint $table) {
            $table->id();
            $table->string('id_ovca');
            $table->date('datum_parenja');
            $table->date('datum_potvrde')->nullable();
            $table->text('napomena')->nullable();
            $table->timestamps();
            $table->index('id_ovca');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parenja');
    }
};
