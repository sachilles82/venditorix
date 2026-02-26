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
        Schema::table('script_stages', function (Blueprint $table) {
            $table->json('empathy_kernel_snapshot')->nullable()->after('total_cost');
            $table->string('empathy_kernel_hash', 64)->nullable()->after('empathy_kernel_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('script_stages', function (Blueprint $table) {
            $table->dropColumn(['empathy_kernel_snapshot', 'empathy_kernel_hash']);
        });
    }
};
