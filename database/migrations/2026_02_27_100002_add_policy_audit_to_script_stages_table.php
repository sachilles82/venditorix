<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('script_stages', function (Blueprint $table) {
            $table->json('policy_audit')->nullable()->after('empathy_kernel_hash');
            $table->string('spec_version')->nullable()->after('policy_audit');
            $table->json('selection_meta')->nullable()->after('spec_version');
            $table->text('error_message')->nullable()->after('selection_meta');
        });
    }

    public function down(): void
    {
        Schema::table('script_stages', function (Blueprint $table) {
            $table->dropColumn(['policy_audit', 'spec_version', 'selection_meta', 'error_message']);
        });
    }
};
