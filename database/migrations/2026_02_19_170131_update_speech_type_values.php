<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('scripts')
            ->where('speech_type', 'nk-pos')
            ->update(['speech_type' => 'verkaufsleitfaden-pos']);

        DB::table('stage_library_examples')
            ->where('speech_type', 'nk-pos')
            ->update(['speech_type' => 'verkaufsleitfaden-pos']);

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('speech_type')->default('verkaufsleitfaden-pos')->change();
        });

        Schema::table('stage_library_examples', function (Blueprint $table) {
            $table->string('speech_type')->default('verkaufsleitfaden-pos')->change();
        });
    }

    public function down(): void
    {
        DB::table('scripts')
            ->where('speech_type', 'verkaufsleitfaden-pos')
            ->update(['speech_type' => 'nk-pos']);

        DB::table('stage_library_examples')
            ->where('speech_type', 'verkaufsleitfaden-pos')
            ->update(['speech_type' => 'nk-pos']);

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('speech_type')->default('nk-pos')->change();
        });

        Schema::table('stage_library_examples', function (Blueprint $table) {
            $table->string('speech_type')->default('nk-pos')->change();
        });
    }
};
