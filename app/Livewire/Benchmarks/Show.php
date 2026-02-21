<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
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
     * Recalculate costs for all results using current prices from AiProviderService.
     *
     * @return array<int, float>
     */
    #[Computed]
    public function currentCosts(): array
    {
        $service = app(AiProviderService::class);
        $costs = [];

        foreach ($this->results as $result) {
            if ($result->status === BenchmarkResultStatus::Completed) {
                $costs[$result->id] = $service->calculateCost(
                    $result->ai_provider,
                    $result->ai_model,
                    $result->prompt_tokens,
                    $result->completion_tokens,
                );
            }
        }

        return $costs;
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
