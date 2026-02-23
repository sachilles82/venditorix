<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beliefs', function (Blueprint $table) {
            $table->string('psychological_layer')->nullable()->after('scope');
            $table->text('positive_reframe_logic')->nullable()->after('psychological_layer');
        });

        DB::table('beliefs')->where('scope', 'general')->update(['psychological_layer' => 'environment']);
        DB::table('beliefs')->where('scope', 'industry')->update(['psychological_layer' => 'experience']);
        DB::table('beliefs')->where('scope', 'product')->update(['psychological_layer' => 'values']);

        Schema::table('beliefs', function (Blueprint $table) {
            $table->string('psychological_layer')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('beliefs', function (Blueprint $table) {
            $table->dropColumn(['psychological_layer', 'positive_reframe_logic']);
        });
    }
};
