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
            ['name' => 'Geschaeftsfuehrer', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49],
            ['name' => 'Privatperson', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Freiberufler', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Angestellter', 'role' => TargetAudienceRole::Beeinflusser, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Fuehrungskraft', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49],
        ];

        foreach ($audiences as $data) {
            TargetAudience::firstOrCreate(
                ['name' => $data['name'], 'user_id' => null],
                ['role' => $data['role'], 'age_group' => $data['age_group']],
            );
        }
    }
}
