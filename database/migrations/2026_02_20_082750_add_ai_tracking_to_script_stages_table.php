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
            $table->string('ai_provider')->nullable()->after('example_size');
            $table->string('ai_model')->nullable()->after('ai_provider');
            $table->unsignedInteger('prompt_tokens')->default(0)->after('ai_model');
            $table->unsignedInteger('completion_tokens')->default(0)->after('prompt_tokens');
            $table->decimal('total_cost', 10, 6)->nullable()->after('completion_tokens');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('script_stages', function (Blueprint $table) {
            $table->dropColumn(['ai_provider', 'ai_model', 'prompt_tokens', 'completion_tokens', 'total_cost']);
        });
    }
};
