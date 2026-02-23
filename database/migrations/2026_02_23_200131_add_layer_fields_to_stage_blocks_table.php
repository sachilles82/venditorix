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
        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->string('belief_reference')->nullable()->after('content');
            $table->string('psychological_layer')->nullable()->after('belief_reference');
            $table->boolean('is_deduced')->default(false)->after('psychological_layer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->dropColumn(['belief_reference', 'psychological_layer', 'is_deduced']);
        });
    }
};
