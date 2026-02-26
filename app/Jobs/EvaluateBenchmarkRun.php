<?php

namespace App\Jobs;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Support\EmpathyKernel;
use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use App\Services\BenchmarkQualityChecker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class EvaluateBenchmarkRun implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public int $tries = 1;

    public function __construct(
        public BenchmarkRun $run,
        public string $provider,
        public string $model,
    ) {
        $this->onQueue('benchmark');
    }

    public function handle(): void
    {
        $completedResults = $this->completedResults();

        if ($completedResults->isEmpty()) {
            return;
        }

        $scenario = $this->run->scenario()
            ->with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->first();

        $kernel = $scenario->empathy_kernel_fixture
            ? EmpathyKernel::fromArray($scenario->empathy_kernel_fixture)
            : null;

        $agent = new QualityEvaluatorAgent(
            stageNumber: 1,
            scenarioContext: $this->buildScenarioContext($scenario),
            beliefs: $scenario->beliefs->pluck('text')->all(),
            texts: $completedResults->values()->map(fn (BenchmarkResult $r) => [
                'id' => $r->id,
                'blocks' => $r->generated_blocks,
            ])->all(),
            kernel: $kernel,
        );

        $this->handleWithAgent($agent, $completedResults, $scenario->beliefs->pluck('text')->all());
    }

    public function handleWithAgent(object $agent, ?Collection $completedResults = null, array $beliefs = []): void
    {
        $completedResults ??= $this->completedResults();

        if ($completedResults->isEmpty()) {
            return;
        }

        $resultCount = $completedResults->count();

        try {
            $response = $agent->prompt(
                'Bewerte die Texte anhand der definierten Kriterien.',
                provider: $this->provider,
                model: $this->model,
            );

            $usage = $response->usage;
            $totalCost = app(AiProviderService::class)->calculateCost(
                $this->provider,
                $this->model,
                $usage->promptTokens,
                $usage->completionTokens,
            );

            $totalTokens = $usage->promptTokens + $usage->completionTokens;
            $evaluations = collect($response['evaluations']);

            foreach ($completedResults->values() as $index => $result) {
                $evaluation = $evaluations->firstWhere('text_id', $result->id)
                    ?? $evaluations->firstWhere('text_id', $index + 1);

                if (! $evaluation) {
                    continue;
                }

                $scores = $evaluation['scores'];

                if (isset($evaluation['mirror_tokens_found'])) {
                    $scores['mirror_tokens_found'] = $evaluation['mirror_tokens_found'];
                }

                $result->evaluations()->updateOrCreate(
                    [
                        'provider' => $this->provider,
                        'model' => $this->model,
                    ],
                    [
                        'scores' => $scores,
                        'summary' => $evaluation['summary'],
                        'overall' => $evaluation['overall'],
                        'cost' => $totalCost / $resultCount,
                        'tokens' => (int) ceil($totalTokens / $resultCount),
                    ],
                );

                if (! empty($beliefs)) {
                    $checker = app(BenchmarkQualityChecker::class);
                    $capResult = $checker->enforceHardCaps(
                        $result->generated_blocks,
                        $beliefs,
                        ['evaluations' => [$evaluation], 'recommends_certification' => false],
                    );

                    if ($capResult['hard_cap_applied']) {
                        $result->evaluations()
                            ->where('provider', $this->provider)
                            ->where('model', $this->model)
                            ->update([
                                'overall' => $capResult['evaluation']['evaluations'][0]['overall'],
                            ]);
                    }
                }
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

    /**
     * @return Collection<int, BenchmarkResult>
     */
    private function completedResults(): Collection
    {
        return $this->run->results()
            ->where('status', BenchmarkResultStatus::Completed)
            ->whereNotNull('generated_blocks')
            ->get();
    }

    private function buildScenarioContext(BenchmarkScenario $scenario): string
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
