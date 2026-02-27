<?php

namespace App\Ai\Agents;

use App\Ai\Support\EmpathyKernel;
use App\Contracts\BeliefResonanceScorer;
use App\Enums\PsychologicalLayer;
use App\Exceptions\EmpathyKernelRequiredException;
use App\Models\Script;
use App\Services\AiProviderService;
use App\Services\EmpathyKernelBuilder;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function __construct(
        private AiProviderService $providerService,
        private EmpathyKernelBuilder $kernelBuilder,
        private BeliefResonanceScorer $resonanceScorer,
    ) {}

    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ?EmpathyKernel $kernel = null): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount, $kernel),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>, usage: \Laravel\Ai\Responses\Data\Usage, meta: \Laravel\Ai\Responses\Data\Meta, empathy_kernel: array|null, empathy_kernel_hash: string|null, selection_meta: array}
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ?string $correctionFeedback = null): array
    {
        $provider = $script->ai_provider ?: config('ai.default');
        $model = $this->providerService->resolveModel($provider, $script->ai_model);

        if (! $correctionFeedback) {
            $this->enrichBeliefsWithReframeLogic($script, $provider, $model);
            $script->load('beliefs');
        }

        $kernel = $this->buildEmpathyKernel($script);

        $selectedBeliefs = $this->selectBeliefs($script);

        if ($kernel) {
            $this->rankBeliefs($selectedBeliefs, $kernel);
        }

        $selectionMeta = collect($selectedBeliefs)->map(fn ($belief, $layer) => [
            'belief_id' => $belief->id,
            'belief_text' => $belief->text,
            'scope' => $belief->scope->value,
            'layer' => $layer,
            'selection_reason' => 'scope_priority',
        ])->values()->all();

        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $kernel);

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
            'empathy_kernel' => $kernel?->toArray(),
            'empathy_kernel_hash' => $kernel?->hash(),
            'selection_meta' => $selectionMeta,
        ];
    }

    /**
     * Build empathy-specific repair hints for the correction loop.
     *
     * @return string Repair hint text to append to correction feedback, or empty string if not applicable.
     */
    public function buildEmpathyRepairHints(?EmpathyKernel $kernel, ?int $empathyAlignment): string
    {
        if (! $kernel || $empathyAlignment === null || $empathyAlignment >= 3) {
            return '';
        }

        $mirrorTokens = implode(', ', $kernel->mirrorTokens);
        $longings = implode(', ', $kernel->longings);
        $fears = implode(', ', $kernel->fears);

        return "EMPATHY-KORREKTUR:\n"
            ."B-Teil: Verwende mindestens ein Mirror Token woertlich: [{$mirrorTokens}]\n"
            ."C-Teil: Verankere mindestens eine Sehnsucht als hoeheren Wert: [{$longings}]\n"
            ."Zeige ein Symptom dieser Angst als filmbare Szene im B-Teil: [{$fears}]";
    }

    private function buildEmpathyKernel(Script $script): ?EmpathyKernel
    {
        if (! $script->empathy_map_id) {
            return null;
        }

        $map = $script->empathyMap;

        if (! $map) {
            if (config('venditorix.empathy_kernel.required')) {
                throw new EmpathyKernelRequiredException(
                    "Script {$script->id} references empathy_map_id {$script->empathy_map_id} but the map no longer exists."
                );
            }

            return null;
        }

        return $this->kernelBuilder->build($map);
    }

    /**
     * Re-rank beliefs by empathy resonance when a kernel is available.
     *
     * Currently one-per-layer, so selection stays the same.
     * Scores become relevant when multiple candidates per layer exist (Phase 2).
     *
     * @param  array<string, \App\Models\Belief>  $selectedBeliefs
     */
    private function rankBeliefs(array $selectedBeliefs, EmpathyKernel $kernel): void
    {
        if (empty($selectedBeliefs)) {
            return;
        }

        $this->resonanceScorer->scoreAndRank(collect($selectedBeliefs), $kernel);
    }

    /**
     * Enrich beliefs with reframe logic (v2: principle + folk_rule).
     *
     * Re-enriches when reframe_version < v2 (auto-upgrade from v1).
     */
    private function enrichBeliefsWithReframeLogic(Script $script, string $provider, string $model): void
    {
        $selectedBeliefs = $this->selectBeliefs($script);
        $need = $script->customer_need;

        foreach ($selectedBeliefs as $belief) {
            if ($belief->needsReframeEnrichment()) {
                $reframeAgent = new ReframeLogicAgent($belief->text, $need);

                $response = $reframeAgent->prompt(
                    'Generiere die positive Reframe-Logik fuer diesen Belief.',
                    provider: $provider,
                    model: $model,
                );

                $belief->update([
                    'positive_reframe_logic' => [
                        'principle' => $response['principle'],
                        'folk_rule' => $response['folk_rule'],
                        'reframe_version' => 'v2',
                    ],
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
