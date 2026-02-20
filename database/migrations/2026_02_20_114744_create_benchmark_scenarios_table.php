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
        Schema::create('benchmark_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('industry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_audience_id')->nullable()->constrained()->nullOnDelete();
            $table->string('formality')->default('sie');
            $table->string('customer_mood')->default('skeptisch');
            $table->string('speech_type')->default('verkaufsleitfaden_pos');
            $table->unsignedSmallInteger('example_count')->default(3);
            $table->string('example_size')->default('mittel');
            $table->boolean('is_seeded')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('benchmark_scenarios');
    }
};
