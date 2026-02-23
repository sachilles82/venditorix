<?php

namespace Database\Seeders;

use App\Models\AiProviderSetting;
use Illuminate\Database\Seeder;

class AiProviderSettingSeeder extends Seeder
{
    public function run(): void
    {
        $providers = array_keys(config('ai.providers', []));

        foreach ($providers as $sortOrder => $slug) {
            AiProviderSetting::firstOrCreate(
                ['provider_slug' => $slug],
                [
                    'is_enabled' => true,
                    'sort_order' => $sortOrder,
                ],
            );
        }
    }
}
