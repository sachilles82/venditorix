<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_audiences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('age_group');
            $table->text('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['name', 'user_id']);
        });

        DB::statement('CREATE UNIQUE INDEX target_audiences_name_global_unique ON target_audiences (name) WHERE user_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS target_audiences_name_global_unique');
        Schema::dropIfExists('target_audiences');
    }
};
