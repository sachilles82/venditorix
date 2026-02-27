<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Wrap existing plain-text positive_reframe_logic values in a JSON envelope.
     *
     * Before: "Echte Sicherheit entsteht durch Werthaltigkeit."
     * After:  {"suggestion":"Echte Sicherheit entsteht durch Werthaltigkeit.","reframe_version":"v1"}
     */
    public function up(): void
    {
        DB::table('beliefs')
            ->whereNotNull('positive_reframe_logic')
            ->where('positive_reframe_logic', '!=', '')
            ->orderBy('id')
            ->each(function (object $belief) {
                $raw = $belief->positive_reframe_logic;

                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['reframe_version'])) {
                    return;
                }

                DB::table('beliefs')
                    ->where('id', $belief->id)
                    ->update([
                        'positive_reframe_logic' => json_encode([
                            'suggestion' => $raw,
                            'reframe_version' => 'v1',
                        ], JSON_UNESCAPED_UNICODE),
                    ]);
            });
    }

    /**
     * Unwrap JSON envelope back to plain-text suggestion string.
     */
    public function down(): void
    {
        DB::table('beliefs')
            ->whereNotNull('positive_reframe_logic')
            ->where('positive_reframe_logic', '!=', '')
            ->orderBy('id')
            ->each(function (object $belief) {
                $decoded = json_decode($belief->positive_reframe_logic, true);

                if (! is_array($decoded)) {
                    return;
                }

                $plainText = $decoded['suggestion']
                    ?? $decoded['folk_rule']
                    ?? $decoded['principle']
                    ?? '';

                DB::table('beliefs')
                    ->where('id', $belief->id)
                    ->update([
                        'positive_reframe_logic' => $plainText ?: null,
                    ]);
            });
    }
};
