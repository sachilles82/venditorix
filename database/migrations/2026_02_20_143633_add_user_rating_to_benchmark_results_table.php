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
        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->decimal('user_rating', 2, 1)->nullable()->after('quality_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benchmark_results', function (Blueprint $table) {
            $table->dropColumn('user_rating');
        });
    }
};
