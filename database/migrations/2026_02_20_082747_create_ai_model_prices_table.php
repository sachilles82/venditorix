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
        Schema::create('ai_model_prices', function (Blueprint $table) {
            $table->id();
            $table->string('provider_slug');
            $table->string('model_slug');
            $table->decimal('input_price_per_1m', 10, 4);
            $table->decimal('output_price_per_1m', 10, 4);
            $table->timestamps();

            $table->unique(['provider_slug', 'model_slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_model_prices');
    }
};
