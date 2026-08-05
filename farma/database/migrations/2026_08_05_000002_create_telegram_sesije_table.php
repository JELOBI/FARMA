<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_sesije', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('telegram_user_id')->unique();
            $table->bigInteger('chat_id');
            // Trenutni korak vođenog unosa: idle | unos_staja | unos_status |
            // unos_interni_broj | unos_boja | unos_pol | unos_cips5 |
            // unos_otac | unos_napomena | unos_potvrda
            $table->string('state', 30)->default('idle');
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_sesije');
    }
};
