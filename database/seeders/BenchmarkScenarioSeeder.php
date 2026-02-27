<?php

namespace Database\Seeders;

use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\CustomerNeed;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\SpeechType;
use App\Models\Belief;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Illuminate\Database\Seeder;

class BenchmarkScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $scenarios = [
            [
                'name' => 'Versicherung — Skeptischer Geschäftsführer',
                'description' => 'Klassisches B2B-Szenario: Lebensversicherung verkaufen an skeptischen Geschäftsführer.',
                'industry' => 'Versicherung',
                'product' => 'Lebensversicherung',
                'audience' => 'Geschaeftsfuehrer',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Skeptisch,
                'customer_need' => CustomerNeed::Sicherheit,
                'sales_tone' => SalesTone::Balanced,
                'fuchs_intensity' => 3,
            ],
            [
                'name' => 'Immobilien — Gleichgueltiger Privatperson',
                'description' => 'Eigentumswohnung an eine gleichgueltige Privatperson im mittleren Alter.',
                'industry' => 'Immobilien',
                'product' => 'Eigentumswohnung',
                'audience' => 'Privatperson',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Gleichgueltig,
                'customer_need' => CustomerNeed::Profit,
                'sales_tone' => SalesTone::Balanced,
                'fuchs_intensity' => 3,
            ],
            [
                'name' => 'Automobil — Skeptischer Privatkunde',
                'description' => 'Neuwagen-Verkauf an einen skeptischen Privatkunden.',
                'industry' => 'Automobil',
                'product' => 'Neuwagen',
                'audience' => 'Privatperson',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Skeptisch,
                'customer_need' => CustomerNeed::Komfort,
                'sales_tone' => SalesTone::Balanced,
                'fuchs_intensity' => 3,
            ],
            [
                'name' => 'Energie — Neugieriger Freiberufler',
                'description' => 'Solaranlage an einen neugierigen Freiberufler.',
                'industry' => 'Energie',
                'product' => 'Solaranlage',
                'audience' => 'Freiberufler',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Neugierig,
                'customer_need' => CustomerNeed::Profit,
                'sales_tone' => SalesTone::Soft,
                'fuchs_intensity' => 2,
            ],
            [
                'name' => 'IT — Genervte Führungskraft',
                'description' => 'Cloud-Lösung an eine genervte Führungskraft.',
                'industry' => 'IT',
                'product' => 'Cloud-Loesung',
                'audience' => 'Fuehrungskraft',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Genervt,
                'customer_need' => CustomerNeed::Komfort,
                'sales_tone' => SalesTone::Assertive,
                'fuchs_intensity' => 4,
            ],
        ];

        foreach ($scenarios as $data) {
            $industry = Industry::where('name', $data['industry'])->whereNull('user_id')->first();
            $product = $industry ? Product::where('name', $data['product'])->where('industry_id', $industry->id)->whereNull('user_id')->first() : null;
            $audience = TargetAudience::where('name', $data['audience'])->whereNull('user_id')->first();

            if (! $industry) {
                continue;
            }

            $scenario = BenchmarkScenario::firstOrCreate(
                ['name' => $data['name'], 'is_seeded' => true],
                [
                    'description' => $data['description'],
                    'industry_id' => $industry->id,
                    'product_id' => $product?->id,
                    'target_audience_id' => $audience?->id,
                    'formality' => $data['formality'],
                    'customer_mood' => $data['customer_mood'],
                    'customer_need' => $data['customer_need'],
                    'sales_tone' => $data['sales_tone'],
                    'fuchs_intensity' => $data['fuchs_intensity'],
                    'speech_type' => SpeechType::VerkaufsleitfadenPos,
                    'example_count' => 3,
                    'example_size' => ExampleSize::Mittel,
                    'is_seeded' => true,
                ],
            );

            // Attach relevant beliefs: 1 general + 1 industry + 1 product
            $beliefIds = Belief::where('scope', BeliefScope::General)->whereNull('user_id')->limit(1)->pluck('id');

            $beliefIds = $beliefIds->merge(
                Belief::where('scope', BeliefScope::Industry)->where('industry_id', $industry->id)->whereNull('user_id')->limit(1)->pluck('id')
            );

            if ($product) {
                $beliefIds = $beliefIds->merge(
                    Belief::where('scope', BeliefScope::Product)->where('product_id', $product->id)->whereNull('user_id')->limit(1)->pluck('id')
                );
            }

            $scenario->beliefs()->syncWithoutDetaching($beliefIds->all());
        }
    }
}
