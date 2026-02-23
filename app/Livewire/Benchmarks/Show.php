<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Jobs\EvaluateBenchmarkRun;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Async;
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

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
        $this->selectedSize = $this->benchmarkRun->selected_sizes[0] ?? null;
        $this->selectedModels = $this->results->pluck('id')->all();
    }

    #[Computed]
    public function results(): Collection
    {
        $query = $this->benchmarkRun->results()
            ->orderByDesc('quality_score');

        if ($this->selectedSize) {
            $query->where('example_size', $this->selectedSize);
        }

        return $query->get();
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

    #[Computed]
    public function totalEvaluationCost(): float
    {
        return (float) $this->benchmarkRun->results()
            ->whereNotNull('evaluation_cost')
            ->sum('evaluation_cost');
    }

    #[Computed]
    public function hasEvaluation(): bool
    {
        return $this->benchmarkRun->results()
            ->whereNotNull('evaluation_overall')
            ->exists();
    }

    #[Async]
    public function evaluateRun(): void
    {
        set_time_limit(120);

        if (! $this->benchmarkRun->isFinished()) {
            return;
        }

        EvaluateBenchmarkRun::dispatchSync(
            $this->benchmarkRun,
            $this->evaluatorProvider,
            $this->evaluatorModel,
        );

        unset($this->results, $this->selectedResults, $this->bestValues);
    }

    #[Async]
    public function processResult(int $resultId): void
    {
        set_time_limit(120);

        $result = $this->benchmarkRun->results()->find($resultId);

        if (! $result || $result->status !== BenchmarkResultStatus::Pending) {
            return;
        }

        $scenario = $this->benchmarkRun->scenario()
            ->with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->first();

        RunBenchmarkModel::dispatchSync($result, $scenario);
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
        return view('livewire.benchmarks.show');
    }
}
