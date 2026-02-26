<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Support\EmpathyKernel;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkScenario;
use App\Models\Script;
use App\Services\AiProviderService;
use App\Services\BenchmarkQualityChecker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RunBenchmarkModel implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public int $tries = 1;

    public function __construct(
        public BenchmarkResult $result,
        public BenchmarkScenario $scenario,
    ) {
        $this->onQueue('benchmark');
    }

    public function handle(): void
    {
        $orchestrator = app(ScriptOrchestratorAgent::class);

        $this->result->update(['status' => BenchmarkResultStatus::Running]);
        $this->result->run->update(['status' => BenchmarkRunStatus::Running]);

        try {
            $script = $this->buildTemporaryScript();

            $kernel = $this->scenario->empathy_kernel_fixture
                ? EmpathyKernel::fromArray($this->scenario->empathy_kernel_fixture)
                : null;

            $agent = $orchestrator->resolveAgent(
                $script,
                1,
                $this->scenario->example_count,
                $kernel,
            );

            $this->result->update(['started_at' => now()]);

            $start = microtime(true);

            $response = $agent->prompt(
                'Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt.',
                provider: $this->result->ai_provider,
                model: $this->result->ai_model,
            );

            $durationMs = max(1, (int) ((microtime(true) - $start) * 1000));

            $usage = $response->usage;

            $providerService = app(AiProviderService::class);
            $cost = $providerService->calculateCost(
                $this->result->ai_provider,
                $this->result->ai_model,
                $usage->promptTokens,
                $usage->completionTokens,
            );

            $transformed = $agent->transformResponse($response->toArray());

            $blocks = collect($transformed['blocks'])->map(fn (array $b) => [
                'block_type' => $b['block_type'],
                'label' => $b['label'],
                'content' => $b['content'],
                'belief_reference' => $b['belief_reference'] ?? null,
            ])->all();

            $checker = new BenchmarkQualityChecker;
            $qualityDetails = $checker->evaluate(
                $blocks,
                $this->scenario->formality,
                $this->scenario->beliefs->pluck('text')->all(),
                $this->scenario->example_count,
            );

            $this->result->update([
                'status' => BenchmarkResultStatus::Completed,
                'prompt_tokens' => $usage->promptTokens,
                'completion_tokens' => $usage->completionTokens,
                'total_cost' => $cost,
                'duration_ms' => $durationMs,
                'raw_output' => method_exists($response, 'toArray') ? $response->toArray() : null,
                'generated_blocks' => $blocks,
                'quality_score' => $qualityDetails['score'],
                'quality_details' => $qualityDetails,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Benchmark model failed', [
                'result_id' => $this->result->id,
                'provider' => $this->result->ai_provider,
                'model' => $this->result->ai_model,
                'error' => $e->getMessage(),
            ]);

            $this->result->update([
                'status' => BenchmarkResultStatus::Error,
                'error_message' => $e->getMessage(),
            ]);
        }

        $this->checkRunCompletion();
    }

    private function buildTemporaryScript(): Script
    {
        $script = new Script;
        $script->id = 0;
        $script->name = "Benchmark: {$this->scenario->name}";
        $script->speech_type = $this->scenario->speech_type;
        $script->formality = $this->scenario->formality;
        $script->customer_mood = $this->scenario->customer_mood;
        $script->sales_tone = $this->scenario->sales_tone;
        $script->industry_id = $this->scenario->industry_id;
        $script->product_id = $this->scenario->product_id;
        $script->target_audience_id = $this->scenario->target_audience_id;
        $script->ai_provider = $this->result->ai_provider;
        $script->ai_model = $this->result->ai_model;

        $script->setRelation('industry', $this->scenario->industry);
        $script->setRelation('product', $this->scenario->product);
        $script->setRelation('targetAudience', $this->scenario->targetAudience);
        $script->setRelation('beliefs', $this->scenario->beliefs);

        return $script;
    }

    private function checkRunCompletion(): void
    {
        $run = $this->result->run;
        $pendingOrRunning = $run->results()
            ->whereIn('status', [BenchmarkResultStatus::Pending, BenchmarkResultStatus::Running])
            ->exists();

        if (! $pendingOrRunning) {
            $allFailed = ! $run->results()
                ->whereNotIn('status', [BenchmarkResultStatus::Error, BenchmarkResultStatus::Failed])
                ->exists();

            $run->update([
                'status' => $allFailed ? BenchmarkRunStatus::Failed : BenchmarkRunStatus::Completed,
            ]);
        }
    }
}
