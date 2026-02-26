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
        Schema::table('empathy_maps', function (Blueprint $table) {
            $table->json('ai_analysis_meta')->nullable()->after('ai_analysis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empathy_maps', function (Blueprint $table) {
            $table->dropColumn('ai_analysis_meta');
        });
    }
};
