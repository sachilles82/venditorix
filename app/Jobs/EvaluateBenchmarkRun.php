<?php

namespace App\Jobs;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Services\AiProviderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class EvaluateBenchmarkRun implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(
        public BenchmarkRun $run,
        public string $provider,
        public string $model,
    ) {}

    public function handle(): void
    {
        $scenario = $this->run->scenario()
            ->with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->first();

        $completedResults = $this->run->results()
            ->where('status', BenchmarkResultStatus::Completed)
            ->whereNotNull('generated_blocks')
            ->get();

        if ($completedResults->isEmpty()) {
            return;
        }

        $agent = new QualityEvaluatorAgent(
            stageNumber: 1,
            scenarioContext: $this->buildScenarioContext($scenario),
            beliefs: $scenario->beliefs->pluck('text')->all(),
            texts: $completedResults->values()->map(fn (BenchmarkResult $r) => [
                'id' => $r->id,
                'blocks' => $r->generated_blocks,
            ])->all(),
        );

        $this->handleWithAgent($agent);
    }

    public function handleWithAgent(object $agent): void
    {
        $completedResults = $this->run->results()
            ->where('status', BenchmarkResultStatus::Completed)
            ->whereNotNull('generated_blocks')
            ->get();

        if ($completedResults->isEmpty()) {
            return;
        }

        try {
            $response = $agent->prompt(
                'Bewerte die Texte anhand der definierten Kriterien.',
                provider: $this->provider,
                model: $this->model,
            );

            $usage = $response->usage;
            $providerService = app(AiProviderService::class);
            $totalCost = $providerService->calculateCost(
                $this->provider,
                $this->model,
                $usage->promptTokens,
                $usage->completionTokens,
            );

            $costPerResult = $completedResults->count() > 0
                ? $totalCost / $completedResults->count()
                : 0;

            $totalTokens = $usage->promptTokens + $usage->completionTokens;
            $tokensPerResult = $completedResults->count() > 0
                ? (int) ceil($totalTokens / $completedResults->count())
                : 0;

            $evaluations = collect($response['evaluations']);

            foreach ($completedResults->values() as $index => $result) {
                $textId = $index + 1;
                $evaluation = $evaluations->firstWhere('text_id', $textId);

                if (! $evaluation) {
                    continue;
                }

                $result->update([
                    'evaluation_scores' => $evaluation['scores'],
                    'evaluation_summary' => $evaluation['summary'],
                    'evaluation_overall' => $evaluation['overall'],
                    'evaluation_cost' => $costPerResult,
                    'evaluation_provider' => $this->provider,
                    'evaluation_model' => $this->model,
                    'evaluation_tokens' => $tokensPerResult,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Benchmark evaluation failed', [
                'run_id' => $this->run->id,
                'provider' => $this->provider,
                'model' => $this->model,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function buildScenarioContext(mixed $scenario): string
    {
        return implode("\n", array_filter([
            "- Branche: {$scenario->industry->name}",
            $scenario->product ? "- Produkt/Dienstleistung: {$scenario->product->name}" : null,
            $scenario->product?->description ? "- Produktbeschreibung: {$scenario->product->description}" : null,
            "- Gespraechstyp: {$scenario->speech_type->label()}",
            "- Anrede: {$scenario->formality->label()}",
            "- Emotionaler Zustand: {$scenario->customer_mood->label()}",
            $scenario->targetAudience ? "- Zielgruppe: {$scenario->targetAudience->name}" : null,
            $scenario->targetAudience?->role ? "- Rolle: {$scenario->targetAudience->role->label()}" : null,
            $scenario->targetAudience?->age_group ? "- Altersgruppe: {$scenario->targetAudience->age_group->label()}" : null,
        ]));
    }
}
