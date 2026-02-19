<?php

namespace Database\Factories;

use App\Enums\SpeechType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StageLibraryExample>
 */
class StageLibraryExampleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stage_number' => 1,
            'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
            'example_number' => fake()->unique()->numberBetween(1, 100),
            'block_a' => fake()->randomElement(['Vermutlich', 'Moeglicherweise', 'Vielleicht']),
            'block_b' => fake()->sentence(),
            'block_c' => fake()->sentence(),
            'block_d' => fake()->randomElement(['oder?', 'nicht wahr?', "stimmt's?"]),
            'full_text' => fake()->paragraph(),
            'category' => null,
            'example_context' => implode("\n", [
                '- Branche: Testbranche',
                '- Produkt/Dienstleistung: Testprodukt',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Testzielgruppe',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Verkaufer wollen nur abschliessen',
                '',
                'Branchenspezifische Kundenbedenken (Testbranche):',
                '1. Testbedenken Branche',
                '',
                'Produktspezifische Kundenbedenken (Testprodukt):',
                '1. Testbedenken Produkt',
            ]),
        ];
    }
}
