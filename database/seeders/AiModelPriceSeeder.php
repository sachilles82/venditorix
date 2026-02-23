<?php

namespace Database\Seeders;

use App\Models\AiModelPrice;
use Illuminate\Database\Seeder;

class AiModelPriceSeeder extends Seeder
{
    /**
     * Default prices per 1M tokens (fallback when OpenRouter is unavailable).
     *
     * @var array<string, array<string, array{input: float, output: float}>>
     */
    private array $defaultPrices = [
        'anthropic' => [
            'claude-sonnet-4-6' => ['input' => 3.0, 'output' => 15.0],
            'claude-sonnet-4-5-20250929' => ['input' => 3.0, 'output' => 15.0],
        ],
        'deepseek' => [
            'deepseek-chat' => ['input' => 0.27, 'output' => 1.10],
        ],
        'gemini' => [
            'gemini-2.5-pro' => ['input' => 1.25, 'output' => 10.0],
        ],
        'openai' => [
            'gpt-5.2' => ['input' => 2.50, 'output' => 10.0],
            'gpt-5.1' => ['input' => 2.0, 'output' => 8.0],
        ],
        'mistral' => [
            'mistral-large-latest' => ['input' => 2.0, 'output' => 6.0],
        ],
    ];

    public function run(): void
    {
        foreach (config('ai.providers', []) as $providerSlug => $provider) {
            foreach (array_keys($provider['models'] ?? []) as $modelSlug) {
                $defaults = $this->defaultPrices[$providerSlug][$modelSlug] ?? null;

                if (! $defaults) {
                    continue;
                }

                AiModelPrice::firstOrCreate(
                    ['provider_slug' => $providerSlug, 'model_slug' => $modelSlug],
                    [
                        'input_price_per_1m' => $defaults['input'],
                        'output_price_per_1m' => $defaults['output'],
                    ],
                );
            }
        }
    }
}
