<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stage_library_examples', function (Blueprint $table) {
            $table->foreignId('industry_id')
                ->nullable()
                ->after('speech_type')
                ->constrained('industries')
                ->nullOnDelete();
        });

        $this->backfillIndustryIds();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_library_examples', function (Blueprint $table) {
            $table->dropConstrainedForeignId('industry_id');
        });
    }

    private function backfillIndustryIds(): void
    {
        $industries = DB::table('industries')->pluck('id', 'name');

        $mapping = [
            'IT-Dienstleistung' => $industries->get('IT'),
            'IT' => $industries->get('IT'),
            'Versicherung' => $industries->get('Versicherung'),
            'Finanzen' => $industries->get('Finanzen'),
            'Steuerberatung' => $industries->get('Finanzen'),
            'Immobilien' => $industries->get('Immobilien'),
            'Automobil' => $industries->get('Automobil'),
            'Energie' => $industries->get('Energie'),
            'Gesundheit' => $industries->get('Gesundheit'),
            'Telekommunikation' => $industries->get('Telekommunikation'),
        ];

        $examples = DB::table('stage_library_examples')
            ->whereNotNull('example_context')
            ->get(['id', 'example_context']);

        foreach ($examples as $example) {
            if (preg_match('/Branche:\s*([^\n\/]+)/', $example->example_context, $matches)) {
                $branche = trim($matches[1]);

                $industryId = $mapping[$branche] ?? null;

                if ($industryId) {
                    DB::table('stage_library_examples')
                        ->where('id', $example->id)
                        ->update(['industry_id' => $industryId]);
                }
            }
        }
    }
};
