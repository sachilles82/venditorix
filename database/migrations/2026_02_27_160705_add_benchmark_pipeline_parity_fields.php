<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->unsignedTinyInteger('fuchs_intensity')->default(3)->after('example_size');
            $table->json('belief_source_meta')->nullable()->after('empathy_kernel_fixture');
        });

        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->foreignId('script_id')->nullable()->after('benchmark_run_id')
                ->constrained('scripts')->nullOnDelete();
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->boolean('is_benchmark')->default(false)->after('belief_source_meta');
        });
    }

    public function down(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->dropColumn(['fuchs_intensity', 'belief_source_meta']);
        });

        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('script_id');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('is_benchmark');
        });
    }
};
