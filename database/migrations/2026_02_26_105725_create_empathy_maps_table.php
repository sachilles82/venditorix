<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empathy_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('persona_name');
            $table->string('age_range')->nullable();
            $table->string('product')->nullable();
            $table->string('market')->nullable();
            $table->string('buying_stage')->default('erstinformation');
            $table->text('data_sources')->nullable();
            $table->unsignedTinyInteger('trust')->default(3);
            $table->unsignedTinyInteger('price_focus')->default(3);
            $table->unsignedTinyInteger('risk_aversion')->default(3);
            $table->unsignedTinyInteger('advice_need')->default(3);
            $table->json('sees')->nullable();
            $table->json('hears')->nullable();
            $table->json('says_does')->nullable();
            $table->json('thinks_feels')->nullable();
            $table->json('pains')->nullable();
            $table->json('gains')->nullable();
            $table->json('barriers')->nullable();
            $table->json('decision_criteria')->nullable();
            $table->text('custom_notes')->nullable();
            $table->text('generated_summary')->nullable();
            $table->json('ai_analysis')->nullable();
            $table->boolean('is_template')->default(false);
            $table->string('template_key')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empathy_maps');
    }
};
