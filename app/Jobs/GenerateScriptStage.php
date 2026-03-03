<?php

namespace App\Jobs;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Pipelines\GenerateWarmUpStage;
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
use App\Services\EmpathyKernelBuilder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    /**
     * The number of seconds the job can run before timing out.
     * Allows for up to 3 correction attempts with AI calls (generation + evaluation each).
     */
    public int $timeout = 300;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        set_time_limit(0);

        $script = $this->stage->script;
        $providerService = app(AiProviderService::class);

        $this->stage->update(['status' => StageStatus::Generating]);

        // V2 Pipeline for Stage 1
        if ($this->stage->stage_number === 1) {
            $this->handleStage1($script, $providerService);

            return;
        }

        // Build provider attempt list: primary + failover chain
        $primaryProvider = $script->ai_provider ?: config('ai.default');
        $primaryModel = $script->ai_model;

        $attempts = collect([['provider' => $primaryProvider, 'model' => $primaryModel]]);

        if (! $script->is_benchmark) {
            $failoverChain = $providerService->getFailoverChain($primaryProvider);
            foreach ($failoverChain as $fallback) {
                $attempts->push([
                    'provider' => $fallback->provider_slug,
                    'model' => $fallback->default_model,
                ]);
            }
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

                    $this->persistKernelSnapshot($result, $script);

                    $policyAudit = $this->validateWirklichkeiten($this->stage);
                    $this->stage->update([
                        'policy_audit' => $policyAudit,
                        'spec_version' => $policyAudit['meta']['spec_version'],
                    ]);

                    $certification = $this->certifyBlocks($script, $this->stage, $policyAudit);

                    if ($certification->passed || $correctionAttempt >= $maxCorrectionAttempts) {
                        if ($correctionAttempt >= $maxCorrectionAttempts
                            && config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation')
                            && $this->hasHardSpecViolations($policyAudit)) {
                            $errorMessage = 'Spec violations remain after max correction attempts';
                            $this->stage->update([
                                'status' => StageStatus::Failed,
                                'error_message' => $errorMessage,
                            ]);
                            throw new \RuntimeException($errorMessage);
                        }
                        break;
                    }

                    // Build correction feedback for next attempt
                    $correctionFeedback = '';

                    if ($policyAudit['meta']['kernel_missing'] ?? false) {
                        $correctionFeedback .= "WARNUNG: Empathy-Kernel fehlt trotz verknuepfter EmpathyMap. Empathy-basierte Qualitaet kann nicht geprueft werden.\n\n";
                    }

                    $correctionFeedback .= 'Korrektur-Anweisung: Dein letzter Entwurf wurde abgelehnt. '
                        ."Grund: {$certification->critique} ";

                    if ($certification->hardCapApplied) {
                        $correctionFeedback .= "HARD-CAP GRUND: {$certification->hardCapReason}. "
                            .'Verwende KEINE Woerter aus dem Schmerz-Cluster des Beliefs im C-Teil! ';
                    }

                    $correctionFeedback .= 'Bitte halte dich strikt an das Pitch-Verbot in Stufe 1 und generiere Teil C neu als reinen Truism.';

                    // Spec-specific repair hints for next correction attempt
                    $specRepairs = $this->buildSpecRepairHints($policyAudit);
                    if ($specRepairs) {
                        $correctionFeedback .= "\n\nSPEC-KORREKTUR:\n{$specRepairs}";
                    }

                    $empathyRepairs = $this->buildEmpathyRepairHints($policyAudit);
                    if ($empathyRepairs) {
                        $correctionFeedback .= "\n\nEMPATHY-DETAIL-KORREKTUR:\n{$empathyRepairs}";
                    }

                    $empathyHints = $orchestrator->buildEmpathyRepairHints(
                        $this->stage->empathy_kernel_snapshot
                            ? EmpathyKernel::fromArray($this->stage->empathy_kernel_snapshot)
                            : null,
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
                    'selection_meta' => $result['selection_meta'] ?? null,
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

    private function handleStage1(Script $script, AiProviderService $providerService): void
    {
        $primaryProvider = $script->ai_provider ?: config('ai.default');
        $primaryModel = $script->ai_model;

        $attempts = collect([['provider' => $primaryProvider, 'model' => $primaryModel]]);

        if (! $script->is_benchmark) {
            $failoverChain = $providerService->getFailoverChain($primaryProvider);
            foreach ($failoverChain as $fallback) {
                $attempts->push([
                    'provider' => $fallback->provider_slug,
                    'model' => $fallback->default_model,
                ]);
            }
        }

        $lastException = null;

        foreach ($attempts as $attempt) {
            try {
                $script->ai_provider = $attempt['provider'];
                $script->ai_model = $attempt['model'];

                $start = microtime(true);

                $kernel = null;
                if ($script->empathy_map_id) {
                    $kernelBuilder = app(EmpathyKernelBuilder::class);
                    $map = $script->empathyMap;
                    if ($map) {
                        $kernel = $kernelBuilder->build($map);
                    }
                }

                $pipeline = app(GenerateWarmUpStage::class);
                $pipeline->handle($script, $kernel, $this->stage);

                // Persist kernel snapshot
                if ($kernel) {
                    $this->stage->update([
                        'empathy_kernel_snapshot' => $kernel->toArray(),
                        'empathy_kernel_hash' => $kernel->hash(),
                    ]);
                }

                // Update provider info on the stage
                $this->stage->update([
                    'ai_provider' => $attempt['provider'],
                    'ai_model' => $attempt['model'] ?? $providerService->resolveModel($attempt['provider'], null),
                    'generated_text' => $this->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
                ]);

                // Generation log
                $duration = (int) ((microtime(true) - $start) * 1000);
                GenerationLog::create([
                    'script_stage_id' => $this->stage->id,
                    'generation_type' => GenerationType::Initial,
                    'ai_provider' => $attempt['provider'],
                    'ai_model' => $attempt['model'] ?? '',
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'total_cost' => 0,
                    'duration_ms' => $duration,
                ]);

                // Update script status
                $allStagesReady = $script->stages()
                    ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                    ->doesntExist();

                $script->update([
                    'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
                ]);

                return;

            } catch (\Throwable $e) {
                $lastException = $e;

                Log::warning('AI provider failed, attempting failover', [
                    'stage_id' => $this->stage->id,
                    'provider' => $attempt['provider'],
                    'error' => $e->getMessage(),
                ]);

                continue;
            }
        }

        Log::error('Stage generation failed after all providers', [
            'stage_id' => $this->stage->id,
            'error' => $lastException?->getMessage(),
        ]);

        $this->stage->update(['status' => StageStatus::Pending]);
        $script->update(['status' => ScriptStatus::Error]);

        throw $lastException;
    }

    private function certifyBlocks(Script $script, ScriptStage $stage, ?array $policyAudit = null): CertificationResult
    {
        $blocks = $stage->blocks()->orderBy('sort_order')->get();
        if ($blocks->isEmpty()) {
            return new CertificationResult(
                passed: false, score: 0, critique: 'No blocks generated.', isCertified: false,
            );
        }

        try {
            $kernel = $stage->empathy_kernel_snapshot
                ? EmpathyKernel::fromArray($stage->empathy_kernel_snapshot)
                : null;

            $evaluator = new QualityEvaluatorAgent(
                stageNumber: $stage->stage_number,
                scenarioContext: app(ScriptOrchestratorAgent::class)->resolveAgent($script, $stage->stage_number, $stage->example_count ?? 3)->scriptContext(),
                beliefs: $script->beliefs->pluck('text')->all(),
                texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
                    'block_type' => $b->block_type,
                    'content' => $b->content,
                ])->all()]],
                kernel: $kernel,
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
                $policyAudit,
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

    /**
     * Run wirklichkeit-specific validators and build policy_audit structure.
     *
     * @return array{checks: array, examples: array, meta: array}
     */
    private function validateWirklichkeiten(ScriptStage $stage): array
    {
        $checker = app(BenchmarkQualityChecker::class);
        $blocks = $stage->blocks()->orderBy('sort_order')->get()->map(fn ($b) => [
            'block_type' => $b->block_type,
            'content' => $b->content,
            'example_index' => $b->example_index,
            'psychological_layer' => $b->psychological_layer,
            'meta' => $b->meta,
        ])->all();

        $kernel = $stage->empathy_kernel_snapshot
            ? EmpathyKernel::fromArray($stage->empathy_kernel_snapshot)
            : null;

        // Per-check audit
        $checks = [
            'a_staffelung' => $checker->checkAStaffelung($blocks),
            'd_variation' => $checker->checkDVariation($blocks),
            'single_hinge_in_c' => $checker->checkSingleHingeInC($blocks),
            'hinge_in_b' => $checker->checkHingeInB($blocks),
            'c_starts_with_hinge' => $checker->checkCStartsWithHinge($blocks),
            'b_starter_overlap' => $checker->checkBStarterOverlap($blocks),
            'scene_cliche' => $checker->checkSceneCliche($blocks),
            'akademik_in_c' => $checker->checkAkademikInC($blocks),
            'c_schablonen' => $checker->checkCSchablonen($blocks),
            'forbidden_b_starters' => $checker->checkForbiddenBStarters($blocks),
        ];

        $beliefTexts = $stage->script->beliefs->pluck('text')->all();
        if (! empty($beliefTexts)) {
            $checks['dornen'] = $checker->checkDornen($blocks, $beliefTexts);
        }

        if ($kernel) {
            $checks['mirror_token_b'] = $checker->checkMirrorTokenInB($blocks, $kernel->mirrorTokens);
            $checks['longing_hinge_c'] = $checker->checkLongingAndHingeInC($blocks, $kernel->longings);
        }

        $perExample = [];
        $exampleIndices = collect($blocks)->pluck('example_index')->unique()->sort()->values();

        foreach ($exampleIndices as $idx) {
            $exampleViolations = [];
            $exampleRepairs = [];

            foreach ($checks as $checkName => $result) {
                foreach ($result['violations'] ?? [] as $v) {
                    if (str_contains($v, "Wirklichkeit {$idx}")) {
                        $exampleViolations[] = "{$checkName}: {$v}";
                    }
                }
                foreach ($result['repairs'] ?? [] as $r) {
                    if (is_array($r)) {
                        if (($r['example_index'] ?? null) == $idx) {
                            $exampleRepairs[] = $r;
                        }
                    } elseif (str_contains($r, "Wirklichkeit {$idx}")) {
                        $exampleRepairs[] = $r;
                    }
                }
            }

            $perExample[$idx] = [
                'passed' => empty($exampleViolations),
                'violations' => $exampleViolations,
                'repairs' => $exampleRepairs,
            ];
        }

        $meta = [
            'spec_version' => config('venditorix.wirklichkeit_spec.version'),
            'hard_mode' => (bool) config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation'),
            'generated_at' => now()->toIso8601String(),
        ];

        $script = $stage->script;
        if ($script->empathy_map_id && ! $stage->empathy_kernel_snapshot) {
            $meta['kernel_missing'] = true;

            Log::warning('Kernel guardrail: empathy_map_id set but kernel snapshot is null', [
                'stage_id' => $stage->id,
                'empathy_map_id' => $script->empathy_map_id,
            ]);
        }

        return [
            'checks' => $checks,
            'examples' => $perExample,
            'meta' => $meta,
        ];
    }

    /**
     * Build targeted repair hints from policy audit for correction feedback.
     */
    private function buildSpecRepairHints(array $audit): string
    {
        $checkHints = collect($audit['checks'] ?? [])
            ->reject(fn (array $r) => $r['passed'] ?? true)
            ->filter(fn (array $r) => ! empty($r['repairs']))
            ->map(fn (array $r, string $check) => strtoupper($check).': '.$this->formatRepairs($r['repairs']));

        $exampleHints = collect($audit['examples'] ?? [])
            ->reject(fn (array $r) => $r['passed'] ?? true)
            ->filter(fn (array $r) => ! empty($r['repairs']))
            ->map(fn (array $r, int|string $idx) => "WIRKLICHKEIT {$idx}: ".$this->formatRepairs($r['repairs']));

        return $checkHints->merge($exampleHints)->implode("\n");
    }

    /**
     * Format repair hints, handling both string and structured repair formats.
     *
     * @param  array<string|array{check: string, hint: string, preserve?: array<string>}>  $repairs
     */
    private function formatRepairs(array $repairs): string
    {
        return collect($repairs)->map(function (string|array $repair) {
            if (is_string($repair)) {
                return $repair;
            }

            $hint = $repair['hint'] ?? '';
            $preserve = $repair['preserve'] ?? [];

            if (! empty($preserve)) {
                $hint .= ' (preserve: '.implode(', ', $preserve).')';
            }

            return $hint;
        })->implode('; ');
    }

    /**
     * Check if any hard spec violations remain in the audit.
     */
    private function hasHardSpecViolations(array $audit): bool
    {
        return collect($audit['checks'] ?? [])
            ->contains(fn (array $result) => ! ($result['passed'] ?? true));
    }

    /**
     * Persist empathy kernel snapshot and hash to stage — Single Source of Truth for all subsequent steps.
     */
    private function persistKernelSnapshot(array $result, Script $script): void
    {
        $kernelData = $result['empathy_kernel'] ?? null;
        $kernelHash = $result['empathy_kernel_hash'] ?? null;

        if ($kernelData !== null) {
            $this->stage->update([
                'empathy_kernel_snapshot' => $kernelData,
                'empathy_kernel_hash' => $kernelHash,
            ]);

            return;
        }

        if ($script->empathy_map_id) {
            Log::warning('Kernel missing despite empathy_map_id', [
                'stage_id' => $this->stage->id,
                'empathy_map_id' => $script->empathy_map_id,
            ]);
        }
    }

    /**
     * Build per-example empathy repair hints from specific check failures in policy_audit.
     *
     * Handles mirror_token_b, longing_hinge_c, and structured repair hints from new checks.
     *
     * @param  array{checks: array, examples: array, meta: array}  $audit
     */
    private function buildEmpathyRepairHints(array $audit): string
    {
        $checks = $audit['checks'] ?? [];
        $hints = [];

        $mirrorCheck = $checks['mirror_token_b'] ?? null;
        if ($mirrorCheck && ! ($mirrorCheck['passed'] ?? true)) {
            foreach ($mirrorCheck['violations'] ?? [] as $violation) {
                if (preg_match('/Wirklichkeit (\d+)/', $violation, $m)) {
                    $tokens = implode(', ', $mirrorCheck['repairs'] ?? []);
                    $hints[] = "Wirklichkeit {$m[1]} (B): nutze 1 MirrorToken in B — verfuegbar: [{$tokens}]";
                }
            }
        }

        $longingCheck = $checks['longing_hinge_c'] ?? null;
        if ($longingCheck && ! ($longingCheck['passed'] ?? true)) {
            foreach ($longingCheck['violations'] ?? [] as $violation) {
                if (preg_match('/Wirklichkeit (\d+)/', $violation, $m)) {
                    $type = str_contains($violation, 'Longing') ? 'Longing-Cluster' : 'Scharnier';
                    $repairs = $longingCheck['repairs'] ?? [];
                    $relevantRepair = collect($repairs)->first(fn (string $r) => str_contains($r, 'Wirklichkeit') ? str_contains($r, "Wirklichkeit {$m[1]}") : true) ?? '';
                    $hints[] = "Wirklichkeit {$m[1]} (C): nutze {$type} — {$relevantRepair}";
                }
            }
        }

        $structuredChecks = ['scene_cliche', 'hinge_in_b', 'single_hinge_in_c', 'c_starts_with_hinge', 'b_starter_overlap', 'akademik_in_c', 'c_schablonen', 'forbidden_b_starters'];
        foreach ($structuredChecks as $checkName) {
            $check = $checks[$checkName] ?? null;
            if ($check && ! ($check['passed'] ?? true)) {
                foreach ($check['repairs'] ?? [] as $repair) {
                    if (is_array($repair)) {
                        $hints[] = "Wirklichkeit {$repair['example_index']}: {$repair['hint']}";
                    }
                }
            }
        }

        return implode("\n", $hints);
    }
}
