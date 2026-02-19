<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('product');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('industry_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('product')->nullable()->after('industry_id');
        });
    }
};
