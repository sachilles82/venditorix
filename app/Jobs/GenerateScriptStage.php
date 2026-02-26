<?php

namespace App\Jobs;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Support\CertificationResult;
use App\Ai\Support\EmpathyKernel;
use App\Enums\GenerationType;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Services\AiProviderService;
use App\Services\BenchmarkQualityChecker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        $script = $this->stage->script;
        $providerService = app(AiProviderService::class);

        $this->stage->update(['status' => StageStatus::Generating]);

        // Build provider attempt list: primary + failover chain
        $primaryProvider = $script->ai_provider ?: config('ai.default');
        $primaryModel = $script->ai_model;

        $attempts = collect([['provider' => $primaryProvider, 'model' => $primaryModel]]);

        $failoverChain = $providerService->getFailoverChain($primaryProvider);
        foreach ($failoverChain as $fallback) {
            $attempts->push([
                'provider' => $fallback->provider_slug,
                'model' => $fallback->default_model,
            ]);
        }

        $lastException = null;

        foreach ($attempts as $attempt) {
            try {
                // Temporarily override the script's provider for this attempt
                $script->ai_provider = $attempt['provider'];
                $script->ai_model = $attempt['model'];

                $start = microtime(true);
                $maxCorrectionAttempts = 2;
                $correctionFeedback = null;
                $result = null;

                for ($correctionAttempt = 0; $correctionAttempt <= $maxCorrectionAttempts; $correctionAttempt++) {
                    // Delete blocks from previous failed attempt
                    if ($correctionAttempt > 0) {
                        $this->stage->blocks()->delete();
                    }

                    $result = $orchestrator->generate(
                        $script,
                        $this->stage->stage_number,
                        $this->stage->example_count ?? 3,
                        $correctionFeedback,
                    );

                    Log::info('Stage reasoning', [
                        'stage_id' => $this->stage->id,
                        'provider' => $attempt['provider'],
                        'reasoning' => $result['reasoning'],
                        'correction_attempt' => $correctionAttempt,
                    ]);

                    foreach ($result['blocks'] as $blockData) {
                        $this->stage->blocks()->create($blockData);
                    }

                    $certification = $this->certifyBlocks($script, $this->stage);

                    if ($certification->passed || $correctionAttempt >= $maxCorrectionAttempts) {
                        break;
                    }

                    // Build correction feedback for next attempt
                    $correctionFeedback = 'Korrektur-Anweisung: Dein letzter Entwurf wurde abgelehnt. '
                        ."Grund: {$certification->critique} ";

                    if ($certification->hardCapApplied) {
                        $correctionFeedback .= "HARD-CAP GRUND: {$certification->hardCapReason}. "
                            .'Verwende KEINE Woerter aus dem Schmerz-Cluster des Beliefs im C-Teil! ';
                    }

                    $correctionFeedback .= 'Bitte halte dich strikt an das Pitch-Verbot in Stufe 1 und generiere Teil C neu als reinen Truism.';

                    $empathyHints = $orchestrator->buildEmpathyRepairHints(
                        isset($result['empathy_kernel']) ? EmpathyKernel::fromArray($result['empathy_kernel']) : null,
                        $certification->empathyAlignment,
                    );

                    if ($empathyHints) {
                        $correctionFeedback .= "\n\n{$empathyHints}";
                    }

                    Log::info('Stage correction triggered', [
                        'stage_id' => $this->stage->id,
                        'score' => $certification->score,
                        'critique' => $certification->critique,
                        'attempt' => $correctionAttempt + 1,
                    ]);
                }

                $generatedText = $this->stage->blocks()
                    ->orderBy('sort_order')
                    ->pluck('content')
                    ->implode(' ');

                // Calculate cost from usage
                $usage = $result['usage'];
                $meta = $result['meta'];
                $actualProvider = $meta->provider ?? $attempt['provider'];
                $actualModel = $meta->model ?? $attempt['model'] ?? '';
                $cost = $providerService->calculateCost(
                    $actualProvider,
                    $actualModel,
                    $usage->promptTokens,
                    $usage->completionTokens,
                );

                $this->stage->update([
                    'status' => StageStatus::Generated,
                    'generated_text' => $generatedText,
                    'reasoning' => $result['reasoning'],
                    'ai_provider' => $actualProvider,
                    'ai_model' => $actualModel,
                    'prompt_tokens' => $usage->promptTokens,
                    'completion_tokens' => $usage->completionTokens,
                    'total_cost' => $cost,
                ]);

                GenerationLog::create([
                    'script_stage_id' => $this->stage->id,
                    'generation_type' => GenerationType::Initial,
                    'ai_provider' => $actualProvider,
                    'ai_model' => $actualModel,
                    'prompt_tokens' => $usage->promptTokens,
                    'completion_tokens' => $usage->completionTokens,
                    'total_cost' => $cost,
                    'duration_ms' => (int) ((microtime(true) - $start) * 1000),
                ]);

                $allStagesReady = $script->stages()
                    ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                    ->doesntExist();

                $script->update([
                    'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
                ]);

                return; // Success - exit the loop

            } catch (\Throwable $e) {
                $lastException = $e;

                Log::warning('AI provider failed, attempting failover', [
                    'stage_id' => $this->stage->id,
                    'provider' => $attempt['provider'],
                    'error' => $e->getMessage(),
                ]);

                continue; // Try next provider
            }
        }

        // All attempts failed
        Log::error('Stage generation failed after all providers', [
            'stage_id' => $this->stage->id,
            'error' => $lastException?->getMessage(),
        ]);

        $this->stage->update(['status' => StageStatus::Pending]);
        $script->update(['status' => ScriptStatus::Error]);

        throw $lastException;
    }

    private function certifyBlocks(Script $script, ScriptStage $stage): CertificationResult
    {
        $blocks = $stage->blocks()->orderBy('sort_order')->get();
        if ($blocks->isEmpty()) {
            return new CertificationResult(
                passed: false, score: 0, critique: 'No blocks generated.', isCertified: false,
            );
        }

        try {
            $evaluator = new QualityEvaluatorAgent(
                stageNumber: $stage->stage_number,
                scenarioContext: app(ScriptOrchestratorAgent::class)->resolveAgent($script, $stage->stage_number, $stage->example_count ?? 3)->scriptContext(),
                beliefs: $script->beliefs->pluck('text')->all(),
                texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
                    'block_type' => $b->block_type,
                    'content' => $b->content,
                ])->all()]],
            );

            $provider = $script->ai_provider ?: config('ai.default');
            $model = app(AiProviderService::class)->resolveModel($provider, $script->ai_model);

            $result = $evaluator->prompt(
                'Bewerte die Texte anhand der Kriterien.',
                provider: $provider,
                model: $model,
            );

            // Phase 2: PHP-Sanitizer — enforce hard caps
            $checker = app(BenchmarkQualityChecker::class);
            $blockArrays = $blocks->map(fn ($b) => [
                'block_type' => $b->block_type,
                'content' => $b->content,
                'psychological_layer' => $b->psychological_layer,
            ])->all();

            $capResult = $checker->enforceHardCaps(
                $blockArrays,
                $script->beliefs->pluck('text')->all(),
                $result->toArray(),
            );

            $sanitizedEval = $capResult['evaluation'];

            $isCertified = $sanitizedEval['recommends_certification'] ?? false;
            $vagueTerms = $sanitizedEval['detected_vague_terms'] ?? [];
            $summary = $sanitizedEval['evaluations'][0]['summary'] ?? '';
            $overallScore = (float) ($sanitizedEval['evaluations'][0]['overall'] ?? 0);
            $reframeLevel = $sanitizedEval['evaluations'][0]['reframe_level'] ?? null;

            if ($capResult['hard_cap_applied']) {
                $summary = "[HARD-CAP] {$capResult['hard_cap_reason']}. {$summary}";
                $isCertified = false;
            }

            $empathyAlignment = $sanitizedEval['evaluations'][0]['empathy_alignment'] ?? null;
            $mirrorTokensFound = $sanitizedEval['evaluations'][0]['mirror_tokens_found'] ?? null;

            $stage->blocks()->update([
                'is_resonance_certified' => $isCertified,
                'detected_vague_terms' => json_encode($vagueTerms),
                'fuchs_ritterschlag' => $isCertified ? $summary : null,
            ]);

            return new CertificationResult(
                passed: $overallScore >= 4.0,
                score: $overallScore,
                critique: $summary,
                isCertified: $isCertified,
                vagueTerms: $vagueTerms,
                hardCapApplied: $capResult['hard_cap_applied'],
                hardCapReason: $capResult['hard_cap_reason'],
                reframeLevel: $reframeLevel,
                empathyAlignment: is_int($empathyAlignment) ? $empathyAlignment : null,
                mirrorTokensFound: is_array($mirrorTokensFound) ? $mirrorTokensFound : null,
            );
        } catch (\Throwable $e) {
            Log::warning('Certification evaluation failed', [
                'stage_id' => $stage->id,
                'error' => $e->getMessage(),
            ]);

            // On evaluation failure, pass through — don't block generation
            return new CertificationResult(
                passed: true, score: 0, critique: '', isCertified: false,
            );
        }
    }
}
