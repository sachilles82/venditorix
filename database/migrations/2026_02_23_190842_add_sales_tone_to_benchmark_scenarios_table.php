<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->string('sales_tone')->default('balanced')->after('customer_mood');
        });
    }

    public function down(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->dropColumn('sales_tone');
        });
    }
};
