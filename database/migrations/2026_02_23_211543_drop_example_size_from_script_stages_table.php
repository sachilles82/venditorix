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
            $table->dropColumn('example_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('script_stages', function (Blueprint $table) {
            $table->string('example_size')->default('mittel')->after('example_count');
        });
    }
};
