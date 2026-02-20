<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\ExampleSize;
use App\Enums\GenerationType;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\GenerationLog;
use App\Models\ScriptStage;
use App\Services\AiProviderService;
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

                $result = $orchestrator->generate(
                    $script,
                    $this->stage->stage_number,
                    $this->stage->example_count ?? 3,
                    $this->stage->example_size ?? ExampleSize::Mittel,
                );

                Log::info('Stage reasoning', [
                    'stage_id' => $this->stage->id,
                    'provider' => $attempt['provider'],
                    'reasoning' => $result['reasoning'],
                ]);

                foreach ($result['blocks'] as $blockData) {
                    $this->stage->blocks()->create($blockData);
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
}
