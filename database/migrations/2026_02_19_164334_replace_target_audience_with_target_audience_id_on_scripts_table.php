<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('target_audience');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('target_audience_id')->nullable()->after('product_id')->constrained('target_audiences')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_audience_id');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('target_audience')->nullable()->after('product_id');
        });
    }
};
