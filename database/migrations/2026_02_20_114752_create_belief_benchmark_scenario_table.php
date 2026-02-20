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
        Schema::create('belief_benchmark_scenario', function (Blueprint $table) {
            $table->foreignId('benchmark_scenario_id')->constrained()->cascadeOnDelete();
            $table->foreignId('belief_id')->constrained()->cascadeOnDelete();
            $table->primary(['benchmark_scenario_id', 'belief_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('belief_benchmark_scenario');
    }
};
