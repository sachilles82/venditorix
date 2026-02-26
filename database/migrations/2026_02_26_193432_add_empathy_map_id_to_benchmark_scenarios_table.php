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
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->foreignId('empathy_map_id')
                ->nullable()
                ->after('target_audience_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empathy_map_id');
        });
    }
};
