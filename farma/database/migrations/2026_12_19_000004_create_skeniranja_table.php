<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log režima skeniranja u štali: svaka akcija (popis, lijek, premještanje,
 * težina, parenje) se bilježi ovdje, sa podacima potrebnim za poništavanje.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skeniranja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('akcija', 30);
            $table->string('id_ovca', 255)->index();
            $table->string('kod', 64)->nullable()->comment('Šta je skenirano/ukucano');
            $table->json('podaci')->nullable()->comment('Parametri akcije i prethodne vrijednosti');
            $table->string('ref_tabela', 40)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->timestamp('ponisteno_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skeniranja');
    }
};
