<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('industry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['name', 'industry_id', 'user_id']);
        });

        DB::statement('CREATE UNIQUE INDEX products_name_industry_global_unique ON products (name, industry_id) WHERE user_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS products_name_industry_global_unique');
        Schema::dropIfExists('products');
    }
};
