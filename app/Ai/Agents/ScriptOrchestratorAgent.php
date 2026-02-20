<?php

namespace App\Ai\Agents;

use App\Enums\ExampleSize;
use App\Models\Script;
use App\Services\AiProviderService;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function __construct(
        private AiProviderService $providerService,
    ) {}

    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount, $exampleSize),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>, usage: \Laravel\Ai\Responses\Data\Usage, meta: \Laravel\Ai\Responses\Data\Meta}
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize);

        $provider = $script->ai_provider ?: config('ai.default');
        $model = $this->providerService->resolveModel($provider, $script->ai_model);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt.",
            provider: $provider,
            model: $model,
        );

        return [
            'reasoning' => $response['reasoning'],
            'blocks' => $response['blocks'],
            'usage' => $response->usage,
            'meta' => $response->meta,
        ];
    }
}
