<?php

namespace Database\Seeders;

use App\Models\Industry;
use Illuminate\Database\Seeder;

class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Versicherung',
            'Immobilien',
            'Finanzen',
            'Automobil',
            'IT',
            'Gesundheit',
            'Telekommunikation',
            'Energie',
        ];

        foreach ($industries as $name) {
            Industry::firstOrCreate(
                ['name' => $name, 'user_id' => null],
            );
        }
    }
}
