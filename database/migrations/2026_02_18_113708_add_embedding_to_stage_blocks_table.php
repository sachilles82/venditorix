<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        try {
            Schema::ensureVectorExtensionExists();
        } catch (\Throwable $e) {
            Log::warning('pgvector extension not available — skipping embedding column.', [
                'error' => $e->getMessage(),
            ]);

            return;
        }

        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->vector('embedding', dimensions: 1536)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('stage_blocks', 'embedding')) {
            return;
        }

        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });
    }
};
