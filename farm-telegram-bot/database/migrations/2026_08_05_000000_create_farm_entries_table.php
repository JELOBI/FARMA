<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_entries', function (Blueprint $table) {
            $table->id();

            // Osnovni podaci o unosu
            $table->date('entry_date');
            $table->unsignedSmallInteger('staja');
            $table->unsignedTinyInteger('status_id');       // 6-13, iz šifrarnika statusa
            $table->string('status_naziv', 50);              // Janje, Naparene, Škart ovce, ...
            $table->string('status_kod', 20);                 // JANJE, NAP, PLAN, SKART, ...

            // Polja specifična za novorođeno janje (status 6)
            $table->string('id_as_a_calve', 50)->nullable();  // npr. "8 ZELENA"
            $table->string('gender', 1)->nullable();          // R ili E

            // Polja specifična za postojeće ovce (statusi 7-13)
            $table->string('zadnjih_5_brojeva_id', 5)->nullable();

            // CIPS broj - uvijek prazan na unosu, vlasnik popunjava naknadno u softveru
            $table->string('reg_name', 20)->nullable();

            // Otac - kratak interni broj ili puni CIPS, format nije striktan
            $table->string('fathers_id', 20)->nullable();

            $table->string('napomena', 255)->nullable();

            // Ko je unio podatak (ime radnika iz forme, ili Telegram username)
            $table->string('entered_by', 100)->nullable();

            // Odakle je unos stigao - trenutno 'web', kod je spreman i za 'telegram'
            $table->enum('source', ['web', 'telegram'])->default('web');

            // Telegram polja ostaju nullable radi kompatibilnosti ako se kanal doda kasnije
            $table->bigInteger('telegram_chat_id')->nullable();
            $table->bigInteger('telegram_message_id')->nullable();

            $table->enum('confirmation_status', ['pending', 'confirmed', 'cancelled'])
                  ->default('pending');

            // Da li je red već pokupljen u dnevni CSV export
            $table->boolean('exported')->default(false);
            $table->timestamp('exported_at')->nullable();

            $table->timestamps();

            $table->index(['entry_date', 'confirmation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farm_entries');
    }
};
