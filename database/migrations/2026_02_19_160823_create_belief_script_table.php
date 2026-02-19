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
        Schema::create('belief_script', function (Blueprint $table) {
            $table->foreignId('belief_id')->constrained()->cascadeOnDelete();
            $table->foreignId('script_id')->constrained()->cascadeOnDelete();
            $table->primary(['belief_id', 'script_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('belief_script');
    }
};
