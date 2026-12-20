<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unosi radnika iz štale (novo janje, uginuće) — sa podacima potrebnim za
 * "Poništi", i oznaka ko je unio janje / uginuće na samoj ovci.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stala_unosi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tip', 20)->comment('janje | uginuce');
            $table->date('datum')->comment('Datum rođenja / uginuća');
            $table->unsignedInteger('stala')->nullable();
            $table->string('majka_cips', 255)->nullable()->comment('Majka iz baze');
            $table->string('majka_broj', 255)->nullable()->comment('Broj majke koja nije u bazi');
            $table->unsignedTinyInteger('broj_zivih')->default(0);
            $table->unsignedTinyInteger('broj_mrtvih')->default(0);
            $table->json('ovce')->nullable()->comment('CIPS-ovi kreiranih janjadi / uginule ovce');
            $table->unsignedBigInteger('janjenje_id')->nullable();
            $table->json('podaci')->nullable()->comment('Prethodne vrijednosti za poništavanje');
            $table->string('opis', 255)->nullable();
            $table->timestamp('ponisteno_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['tip', 'datum']);
        });

        Schema::table('ovca_new', function (Blueprint $table) {
            // Stara baza je imala created_at; za svaki slučaj ako ga nema
            if (!Schema::hasColumn('ovca_new', 'created_at')) {
                $table->dateTime('created_at')->nullable()->useCurrent();
            }
            $table->unsignedBigInteger('unio_id')->nullable()->comment('Ko je registrovao ovcu/janje');
            $table->string('uzrok_uginuca', 30)->nullable()->after('napomena_izlaska');
            $table->unsignedBigInteger('izlazak_unio_id')->nullable()->after('uzrok_uginuca');
            $table->dateTime('izlazak_uneseno_at')->nullable()->after('izlazak_unio_id');
        });
    }

    public function down(): void
    {
        Schema::table('ovca_new', function (Blueprint $table) {
            $table->dropColumn(['unio_id', 'uzrok_uginuca', 'izlazak_unio_id', 'izlazak_uneseno_at']);
        });

        Schema::dropIfExists('stala_unosi');
    }
};
