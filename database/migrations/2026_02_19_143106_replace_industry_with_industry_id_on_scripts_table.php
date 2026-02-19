<?php

use App\Models\Industry;
use App\Models\Script;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('industry_id')->nullable()->after('speech_type')->constrained()->nullOnDelete();
        });

        // Migrate existing data: create user-owned industries from free-text values
        Script::whereNotNull('industry')->each(function (Script $script) {
            $industry = Industry::firstOrCreate(
                ['name' => $script->getRawOriginal('industry'), 'user_id' => $script->user_id],
            );
            $script->update(['industry_id' => $industry->id]);
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('industry');
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->string('industry')->nullable()->after('speech_type');
        });

        Script::with('industry')->whereNotNull('industry_id')->each(function (Script $script) {
            $script->update(['industry' => $script->industry->name]);
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('industry_id');
        });
    }
};
