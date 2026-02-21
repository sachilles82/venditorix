<?php

namespace Database\Seeders;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\TargetAudience;
use Illuminate\Database\Seeder;

class TargetAudienceSeeder extends Seeder
{
    public function run(): void
    {
        $audiences = [
            ['name' => 'Geschaeftsfuehrer', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49, 'description' => 'Geschaeftsfuehrer eines mittelstaendischen Unternehmens, verantwortlich fuer strategische und finanzielle Entscheidungen.'],
            ['name' => 'Privatperson', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39, 'description' => 'Privatkunde mittleren Alters, der fuer sich oder die Familie eine groessere Anschaffung plant.'],
            ['name' => 'Freiberufler', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39, 'description' => 'Selbststaendiger Freiberufler, der eigenstaendig ueber Investitionen und Ausgaben entscheidet.'],
            ['name' => 'Angestellter', 'role' => TargetAudienceRole::Beeinflusser, 'age_group' => AgeGroup::From30To39, 'description' => 'Angestellter mit Einfluss auf die Kaufentscheidung, aber nicht alleiniger Entscheider.'],
            ['name' => 'Fuehrungskraft', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49, 'description' => 'Erfahrene Fuehrungskraft mit Budget-Verantwortung und Entscheidungskompetenz im Unternehmen.'],
        ];

        foreach ($audiences as $data) {
            TargetAudience::updateOrCreate(
                ['name' => $data['name'], 'user_id' => null],
                [
                    'role' => $data['role'],
                    'age_group' => $data['age_group'],
                    'description' => $data['description'],
                ],
            );
        }
    }
}
