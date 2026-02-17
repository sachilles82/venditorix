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
        Schema::create('stage_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('script_stage_id')->constrained()->cascadeOnDelete();
            $table->string('block_type');
            $table->string('label');
            $table->text('content');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_user_edited')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_blocks');
    }
};
