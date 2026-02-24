<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\EvaluateBenchmarkRun;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    /** @var array<int> */
    public array $selectedModels = [];

    public string $sortBy = 'quality';

    public ?string $selectedSize = null;

    public string $evaluatorProvider = 'anthropic';

    public string $evaluatorModel = 'claude-sonnet-4-6';

    public ?string $activeEvaluationTab = null;

    public bool $isEvaluating = false;

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results.evaluations']);
        $this->selectedSize = $this->benchmarkRun->selected_sizes[0] ?? null;
        $this->selectedModels = $this->results->pluck('id')->all();

        $this->activeEvaluationTab = $this->benchmarkRun->results
            ->flatMap->evaluations
            ->map(fn ($e) => "{$e->provider}|{$e->model}")
            ->unique()
            ->first();
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->when($this->selectedSize, fn ($query) => $query->where('example_size', $this->selectedSize))
            ->get();
    }

    /** @return array<string>|null */
    #[Computed]
    public function availableSizes(): ?array
    {
        return $this->benchmarkRun->selected_sizes;
    }

    #[Computed]
    public function selectedResults(): Collection
    {
        $filtered = $this->results->filter(
            fn (BenchmarkResult $r) => in_array($r->id, $this->selectedModels)
        );

        return match ($this->sortBy) {
            'cost' => $filtered->sortBy(fn (BenchmarkResult $r) => $this->currentCosts[$r->id] ?? PHP_FLOAT_MAX)->values(),
            'speed' => $filtered->sortBy('duration_ms')->values(),
            default => $filtered->sortByDesc('quality_score')->values(),
        };
    }

    /**
     * Get stored costs for all completed results.
     *
     * @return array<int, float>
     */
    #[Computed]
    public function currentCosts(): array
    {
        return $this->results
            ->where('status', BenchmarkResultStatus::Completed)
            ->mapWithKeys(fn (BenchmarkResult $r) => [$r->id => (float) $r->total_cost])
            ->all();
    }

    /**
     * @return array{tokens: int|null, cost: float|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->selectedResults->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        $costs = $this->currentCosts;
        $selectedCosts = $completed
            ->map(fn (BenchmarkResult $r) => $costs[$r->id] ?? null)
            ->filter();

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $selectedCosts->isNotEmpty() ? $selectedCosts->min() : null,
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    /** @return array<string, array{label: string, models: array<string, array{label: string}>}> */
    #[Computed]
    public function evaluatorModels(): array
    {
        return app(AiProviderService::class)
            ->getActiveProviders()
            ->mapWithKeys(fn ($setting) => [
                $setting->provider_slug => [
                    'label' => config("ai.providers.{$setting->provider_slug}.label", $setting->provider_slug),
                    'models' => config("ai.providers.{$setting->provider_slug}.models", []),
                ],
            ])
            ->all();
    }

    /** @return array<string, string> Tab key (provider|model) => model label */
    #[Computed]
    public function evaluationTabs(): array
    {
        return $this->benchmarkRun->results
            ->flatMap->evaluations
            ->unique(fn ($e) => "{$e->provider}|{$e->model}")
            ->mapWithKeys(fn ($e) => [
                "{$e->provider}|{$e->model}" => $e->modelLabel(),
            ])
            ->all();
    }

    /** @return array<int, \App\Models\BenchmarkEvaluation> Keyed by benchmark_result_id */
    #[Computed]
    public function activeEvaluations(): array
    {
        if (! $this->activeEvaluationTab) {
            return [];
        }

        [$provider, $model] = explode('|', $this->activeEvaluationTab);

        return $this->benchmarkRun->results
            ->mapWithKeys(function ($result) use ($provider, $model) {
                $eval = $result->evaluations
                    ->first(fn ($e) => $e->provider === $provider && $e->model === $model);

                return $eval ? [$result->id => $eval] : [];
            })
            ->all();
    }

    #[Computed]
    public function totalEvaluationCost(): float
    {
        return (float) $this->benchmarkRun->results
            ->flatMap->evaluations
            ->sum('cost');
    }

    #[Computed]
    public function hasEvaluation(): bool
    {
        return $this->benchmarkRun->results
            ->flatMap->evaluations
            ->isNotEmpty();
    }

    public function evaluateRun(): void
    {
        if (! $this->benchmarkRun->isFinished()) {
            return;
        }

        $this->isEvaluating = true;

        $runId = $this->benchmarkRun->id;
        $provider = $this->evaluatorProvider;
        $model = $this->evaluatorModel;

        Concurrency::defer([
            fn () => (new EvaluateBenchmarkRun(
                BenchmarkRun::findOrFail($runId),
                $provider,
                $model,
            ))->handle(),
        ]);
    }

    public function startRun(): void
    {
        $pendingIds = $this->benchmarkRun->results()
            ->where('status', BenchmarkResultStatus::Pending)
            ->pluck('id')
            ->all();

        if (empty($pendingIds)) {
            return;
        }

        $this->benchmarkRun->update(['status' => BenchmarkRunStatus::Running]);

        $scenarioId = $this->benchmarkRun->benchmark_scenario_id;

        $tasks = [];

        foreach ($pendingIds as $id) {
            $tasks["result-{$id}"] = function () use ($id, $scenarioId) {
                $result = BenchmarkResult::findOrFail($id);
                $scenario = BenchmarkScenario::with(['beliefs', 'industry', 'product', 'targetAudience'])
                    ->findOrFail($scenarioId);

                (new RunBenchmarkModel($result, $scenario))->handle();
            };
        }

        Concurrency::defer($tasks);
    }

    public function updatedEvaluatorProvider(): void
    {
        $models = $this->evaluatorModels[$this->evaluatorProvider]['models'] ?? [];
        $this->evaluatorModel = array_key_first($models) ?? '';
    }

    public function updatedSelectedSize(): void
    {
        unset($this->results, $this->selectedResults, $this->bestValues, $this->currentCosts);
        $this->selectedModels = $this->results->pluck('id')->all();
    }

    public function toggleModel(int $resultId): void
    {
        if (in_array($resultId, $this->selectedModels)) {
            $this->selectedModels = array_values(array_diff($this->selectedModels, [$resultId]));
        } else {
            $this->selectedModels[] = $resultId;
        }

        unset($this->selectedResults, $this->bestValues, $this->currentCosts);
    }

    public function rateResult(int $resultId, float $rating): void
    {
        $result = BenchmarkResult::find($resultId);

        if (! $result || $result->benchmark_run_id !== $this->benchmarkRun->id) {
            return;
        }

        if ($rating < 1 || $rating > 5 || floor($rating) !== $rating) {
            return;
        }

        $result->update(['user_rating' => (int) $rating]);
        unset($this->results, $this->selectedResults, $this->currentCosts);
    }

    public function render(): View
    {
        if ($this->isEvaluating) {
            $hasExpectedEval = $this->benchmarkRun->results
                ->contains(fn ($r) => $r->evaluations
                    ->contains(fn ($e) => $e->provider === $this->evaluatorProvider && $e->model === $this->evaluatorModel)
                );

            if ($hasExpectedEval) {
                $this->isEvaluating = false;
                $this->activeEvaluationTab = "{$this->evaluatorProvider}|{$this->evaluatorModel}";
                unset($this->results, $this->selectedResults, $this->bestValues, $this->hasEvaluation, $this->totalEvaluationCost, $this->evaluationTabs, $this->activeEvaluations);
            }
        }

        return view('livewire.benchmarks.show');
    }
}
