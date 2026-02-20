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
        Schema::create('benchmark_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('benchmark_run_id')->constrained()->cascadeOnDelete();
            $table->string('ai_provider');
            $table->string('ai_model');
            $table->string('status')->default('pending');
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->decimal('total_cost', 10, 6)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('raw_output')->nullable();
            $table->json('generated_blocks')->nullable();
            $table->decimal('quality_score', 3, 1)->nullable();
            $table->json('quality_details')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('benchmark_results');
    }
};
