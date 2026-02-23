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
        Schema::create('benchmark_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('benchmark_result_id')->constrained()->cascadeOnDelete();
            $table->json('scores');
            $table->text('summary');
            $table->decimal('overall', 2, 1);
            $table->decimal('cost', 10, 6);
            $table->string('provider');
            $table->string('model');
            $table->unsignedInteger('tokens');
            $table->timestamps();

            $table->unique(['benchmark_result_id', 'provider', 'model']);
        });

        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->dropColumn([
                'evaluation_scores',
                'evaluation_summary',
                'evaluation_overall',
                'evaluation_cost',
                'evaluation_provider',
                'evaluation_model',
                'evaluation_tokens',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->json('evaluation_scores')->nullable()->after('user_rating');
            $table->text('evaluation_summary')->nullable()->after('evaluation_scores');
            $table->decimal('evaluation_overall', 2, 1)->nullable()->after('evaluation_summary');
            $table->decimal('evaluation_cost', 10, 6)->nullable()->after('evaluation_overall');
            $table->string('evaluation_provider')->nullable()->after('evaluation_cost');
            $table->string('evaluation_model')->nullable()->after('evaluation_provider');
            $table->unsignedInteger('evaluation_tokens')->nullable()->after('evaluation_model');
        });

        Schema::dropIfExists('benchmark_evaluations');
    }
};
