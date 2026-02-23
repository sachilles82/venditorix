<?php

namespace App\Ai\Agents;

use App\Enums\PsychologicalLayer;
use App\Models\Script;
use App\Services\AiProviderService;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function __construct(
        private AiProviderService $providerService,
    ) {}

    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>, usage: \Laravel\Ai\Responses\Data\Usage, meta: \Laravel\Ai\Responses\Data\Meta}
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount);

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

    /**
     * Select exactly one belief per PsychologicalLayer, prioritizing relevance.
     *
     * @return array<string, \App\Models\Belief>
     */
    public function selectBeliefs(Script $script): array
    {
        $beliefs = $script->beliefs;
        $selected = [];

        foreach (PsychologicalLayer::cases() as $layer) {
            $layerBeliefs = $beliefs->where('psychological_layer', $layer);

            // Priority: product-specific > industry-specific > general
            $best = $layerBeliefs->sortBy(function ($belief) {
                return match ($belief->scope->value) {
                    'product' => 0,
                    'industry' => 1,
                    'general' => 2,
                };
            })->first();

            if ($best) {
                $selected[$layer->value] = $best;
            }
        }

        return $selected;
    }
}
