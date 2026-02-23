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
            $table->boolean('is_resonance_certified')->default(false)->after('is_deduced');
            $table->json('detected_vague_terms')->nullable()->after('is_resonance_certified');
            $table->text('fuchs_ritterschlag')->nullable()->after('detected_vague_terms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->dropColumn(['is_resonance_certified', 'detected_vague_terms', 'fuchs_ritterschlag']);
        });
    }
};
