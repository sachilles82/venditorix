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
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ?string $correctionFeedback = null): array
    {
        $provider = $script->ai_provider ?: config('ai.default');
        $model = $this->providerService->resolveModel($provider, $script->ai_model);

        if (! $correctionFeedback) {
            $this->enrichBeliefsWithReframeLogic($script, $provider, $model);
            $script->load('beliefs');
        }

        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount);

        $promptText = "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt.";

        if ($correctionFeedback) {
            $promptText .= "\n\n{$correctionFeedback}";
        }

        $response = $agent->prompt(
            $promptText,
            provider: $provider,
            model: $model,
        );

        $transformed = $agent->transformResponse($response->toArray());

        return [
            'reasoning' => $transformed['reasoning'],
            'blocks' => $transformed['blocks'],
            'usage' => $response->usage,
            'meta' => $response->meta,
        ];
    }

    /**
     * Prüft, ob Beliefs noch keine Reframe-Logik haben und generiert diese.
     */
    private function enrichBeliefsWithReframeLogic(Script $script, string $provider, string $model): void
    {
        $selectedBeliefs = $this->selectBeliefs($script);
        $need = $script->customer_need;

        foreach ($selectedBeliefs as $belief) {
            if (empty($belief->positive_reframe_logic)) {
                $reframeAgent = new ReframeLogicAgent($belief->text, $need);

                $response = $reframeAgent->prompt(
                    'Generiere die positive Reframe-Logik fuer diesen Belief.',
                    provider: $provider,
                    model: $model,
                );

                // Direkt speichern! Spart künftig Tokens, Latenz und Geld.
                $belief->update([
                    'positive_reframe_logic' => $response['suggestion'],
                ]);
            }
        }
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
