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
            $table->date('entry_date');
            $table->unsignedSmallInteger('staja');
            $table->unsignedTinyInteger('status_id');
            $table->string('status_naziv', 50);
            $table->string('status_kod', 20);
            $table->string('id_as_a_calve', 50)->nullable();
            $table->string('gender', 1)->nullable();
            $table->string('zadnjih_5_brojeva_id', 5)->nullable();
            $table->string('reg_name', 20)->nullable();
            $table->string('fathers_id', 20)->nullable();
            $table->string('mothers_id', 20)->nullable();
            $table->string('napomena', 255)->nullable();
            $table->string('entered_by', 100)->nullable();
            $table->enum('source', ['web', 'telegram'])->default('web');
            $table->bigInteger('telegram_chat_id')->nullable();
            $table->bigInteger('telegram_message_id')->nullable();
            $table->enum('confirmation_status', ['pending', 'confirmed', 'cancelled'])->default('pending');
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