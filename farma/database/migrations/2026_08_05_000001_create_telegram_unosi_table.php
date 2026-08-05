<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_unosi', function (Blueprint $table) {
            $table->id();
            $table->date('datum')->index();
            $table->unsignedTinyInteger('staja');
            $table->unsignedTinyInteger('status_id');
            $table->string('status_naziv', 50);
            // Popunjeno SAMO za JANJE — interni_broj + boja (npr. "8 ZELENA")
            $table->string('id_as_a_calve', 100)->nullable();
            // Uvijek prazno — vlasnik naknadno upisuje u softver
            $table->string('reg_name', 50)->nullable();
            // Popunjeno za sve OSIM JANJE — zadnjih 5 cifara CIPS-a
            $table->string('zadnjih_5_id', 10)->nullable();
            // Pol — samo za JANJE (R = žensko, E = muško)
            $table->char('gender', 1)->nullable();
            // Otac — za JANJE, Naparene, Plan parenja
            $table->string('fathers_id', 50)->nullable();
            $table->string('napomena', 500)->nullable();
            $table->string('telegram_user', 100)->nullable();
            $table->bigInteger('telegram_chat_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_unosi');
    }
};
