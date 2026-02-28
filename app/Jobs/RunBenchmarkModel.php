<?php

namespace App\Jobs;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkScenario;
use App\Models\Script;
use App\Services\BenchmarkQualityChecker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RunBenchmarkModel implements ShouldQueue
{
    use Queueable;

    /**
     * Correction loop (up to 3 AI calls) + quality evaluation can take 3-5 minutes.
     */
    public int $timeout = 600;

    /**
     * Allow a retry in case the process is killed by an external timeout
     * (e.g. queue:listen process timeout).
     */
    public int $tries = 2;

    public function __construct(
        public BenchmarkResult $result,
        public BenchmarkScenario $scenario,
        public int $userId,
    ) {
        $this->onQueue('benchmark');
    }

    public function handle(): void
    {
        set_time_limit(0);

        $this->result->update([
            'status' => BenchmarkResultStatus::Running,
            'started_at' => now(),
        ]);
        $this->result->run->update(['status' => BenchmarkRunStatus::Running]);

        try {
            $start = microtime(true);

            $script = $this->createBenchmarkScript();
            $script->beliefs()->sync($this->scenario->beliefs->pluck('id'));

            $stage = $script->stages()->create([
                'stage_number' => 1,
                'name' => 'Aufwärmphase und Vertrauensaufbau',
                'status' => StageStatus::Generating,
                'example_count' => $this->scenario->example_count,
            ]);

            GenerateScriptStage::dispatchSync($stage);

            $stage->refresh();
            $durationMs = max(1, (int) ((microtime(true) - $start) * 1000));

            $blocks = $stage->blocks()->orderBy('sort_order')->get()->map(fn ($b) => [
                'block_type' => $b->block_type,
                'label' => $b->label ?? $b->block_type,
                'content' => $b->content,
                'belief_reference' => $b->belief_reference ?? null,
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
                'script_id' => $script->id,
                'prompt_tokens' => $stage->prompt_tokens ?? 0,
                'completion_tokens' => $stage->completion_tokens ?? 0,
                'total_cost' => $stage->total_cost,
                'duration_ms' => $durationMs,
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

    private function createBenchmarkScript(): Script
    {
        return Script::create([
            'user_id' => $this->userId,
            'name' => "Benchmark: {$this->scenario->name}",
            'speech_type' => $this->scenario->speech_type,
            'formality' => $this->scenario->formality,
            'customer_mood' => $this->scenario->customer_mood,
            'sales_tone' => $this->scenario->sales_tone,
            'customer_need' => $this->scenario->customer_need,
            'fuchs_intensity' => $this->scenario->fuchs_intensity,
            'industry_id' => $this->scenario->industry_id,
            'product_id' => $this->scenario->product_id,
            'target_audience_id' => $this->scenario->target_audience_id,
            'empathy_map_id' => $this->scenario->empathy_map_id,
            'ai_provider' => $this->result->ai_provider,
            'ai_model' => $this->result->ai_model,
            'belief_source_meta' => $this->scenario->belief_source_meta,
            'status' => ScriptStatus::Generating,
            'is_benchmark' => true,
        ]);
    }

    /**
     * Handle a job failure (e.g. process killed by external timeout).
     */
    public function failed(?\Throwable $exception): void
    {
        Log::warning('Benchmark model job failed', [
            'result_id' => $this->result->id,
            'provider' => $this->result->ai_provider,
            'model' => $this->result->ai_model,
            'error' => $exception?->getMessage(),
        ]);

        $this->result->update([
            'status' => BenchmarkResultStatus::Error,
            'error_message' => $exception?->getMessage() ?? 'Job failed unexpectedly',
        ]);

        $this->checkRunCompletion();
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
