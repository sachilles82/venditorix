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
        Schema::create('stage_library_examples', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('stage_number')->index();
            $table->string('speech_type')->default('nk-pos');
            $table->unsignedSmallInteger('example_number');
            $table->text('block_a');
            $table->text('block_b');
            $table->text('block_c');
            $table->text('block_d')->nullable();
            $table->text('full_text');
            $table->string('category')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stage_library_examples');
    }
};
