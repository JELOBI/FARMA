<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Magacin hrane: šifarnik hraniva, mješanja (mixerica) i knjiga promjena.
 * Stanje se ne čuva, nego je zbir kolicina_kg neponištenih promjena.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hraniva', function (Blueprint $table) {
            $table->id();
            $table->string('naziv', 100)->unique();
            $table->string('jedinica', 30)->nullable()->comment('Dodatna jedinica: bala, kašika, vreća...');
            $table->decimal('jedinica_kg', 10, 2)->nullable()->comment('Prosječna težina jedne jedinice');
            $table->decimal('minimum_kg', 12, 2)->nullable()->comment('Upozori kad zaliha padne ispod');
            $table->boolean('aktivno')->default(true);
            $table->timestamps();
        });

        Schema::create('hrana_mjesanja', function (Blueprint $table) {
            $table->id();
            $table->string('kljuc', 36)->unique()->comment('Sprečava dvostruko snimanje iste forme');
            $table->date('datum')->index();
            $table->unsignedInteger('stala')->nullable();
            $table->string('napomena', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('ponisteno_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hrana_promjene', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hranivo_id')->constrained('hraniva');
            $table->foreignId('mjesanje_id')->nullable()->constrained('hrana_mjesanja');
            $table->string('tip', 20)->comment('pocetno | nabavka | mjesanje | otpis | popis');
            $table->date('datum');
            $table->decimal('kolicina_kg', 12, 2)->comment('Ulaz je plus, izlaz minus; za popis razlika');
            $table->decimal('stvarno_kg', 12, 2)->nullable()->comment('Samo popis: izmjereno stanje');
            $table->decimal('uneseno', 12, 2)->comment('Kako je upisano, u jedinici ispod');
            $table->string('uneseno_jedinica', 30)->comment('kg, t ili naziv jedinice hraniva');
            $table->string('razlog', 20)->nullable()->comment('Samo otpis');
            $table->string('dobavljac', 150)->nullable();
            $table->decimal('cijena', 12, 2)->nullable()->comment('Ukupna cijena nabavke, KM');
            $table->string('napomena', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('ponisteno_at')->nullable();
            $table->unsignedBigInteger('ponistio_id')->nullable();
            $table->timestamps();

            $table->index(['hranivo_id', 'datum']);
            $table->index(['tip', 'datum']);
        });

        foreach (['Sijeno', 'Silaža', 'Slama'] as $naziv) {
            DB::table('hraniva')->insert(['naziv' => $naziv, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrana_promjene');
        Schema::dropIfExists('hrana_mjesanja');
        Schema::dropIfExists('hraniva');
    }
};
