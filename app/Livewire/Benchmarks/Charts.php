<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class Charts extends Component
{
    public string $selectedRunId = '';

    #[Reactive]
    public string $scenarioFilter = '';

    /** @var array<int, array{model: string, provider: string, cost: float, duration: float, quality: float, prompt_tokens: int, completion_tokens: int}> */
    public array $chartData = [];

    /** @var array<int, array{model: string, quality_pct: float, cost_pct: float, speed_pct: float}> */
    public array $overviewData = [];

    public function mount(): void
    {
        $this->loadChartData();
    }

    #[Computed]
    public function availableRuns(): Collection
    {
        return BenchmarkRun::with('scenario')
            ->where('status', BenchmarkRunStatus::Completed)
            ->when($this->scenarioFilter, fn ($query) => $query->where('benchmark_scenario_id', $this->scenarioFilter))
            ->latest()
            ->get();
    }

    public function updatedSelectedRunId(): void
    {
        $this->loadChartData();
    }

    public function updatedScenarioFilter(): void
    {
        $this->selectedRunId = '';
        $this->loadChartData();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.charts');
    }

    private function loadChartData(): void
    {
        $this->chartData = $this->buildChartData();
        $this->overviewData = $this->buildOverviewData($this->chartData);
    }

    /**
     * @return array<int, array{model: string, provider: string, cost: float, duration: float, quality: float, prompt_tokens: int, completion_tokens: int}>
     */
    private function buildChartData(): array
    {
        $query = BenchmarkResult::query()
            ->where('status', BenchmarkResultStatus::Completed);

        if ($this->selectedRunId) {
            $query->where('benchmark_run_id', $this->selectedRunId);
        }

        if ($this->scenarioFilter) {
            $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter));
        }

        return $query
            ->selectRaw('ai_provider, ai_model')
            ->selectRaw('AVG(total_cost) as cost')
            ->selectRaw('AVG(duration_ms) as duration')
            ->selectRaw('AVG(quality_score) as quality')
            ->selectRaw('AVG(prompt_tokens) as prompt_tokens')
            ->selectRaw('AVG(completion_tokens) as completion_tokens')
            ->groupBy('ai_provider', 'ai_model')
            ->get()
            ->map(fn ($row) => [
                'model' => config("ai.providers.{$row->ai_provider}.models.{$row->ai_model}.label", $row->ai_model),
                'provider' => $row->ai_provider,
                'cost' => round((float) $row->cost, 6),
                'duration' => round((float) $row->duration / 1000, 1),
                'quality' => round((float) $row->quality, 1),
                'prompt_tokens' => (int) round((float) $row->prompt_tokens),
                'completion_tokens' => (int) round((float) $row->completion_tokens),
            ])
            ->sortBy('model')
            ->values()
            ->all();
    }

    /**
     * Normalize metrics to 0-100%. Cost and duration are inverted (lower = better = higher %).
     *
     * @param  array<int, array{model: string, cost: float, duration: float, quality: float}>  $data
     * @return array<int, array{model: string, quality_pct: float, cost_pct: float, speed_pct: float}>
     */
    private function buildOverviewData(array $data): array
    {
        if (empty($data)) {
            return [];
        }

        $maxQuality = max(array_column($data, 'quality'));
        $minCost = min(array_column($data, 'cost'));
        $minDuration = min(array_column($data, 'duration'));

        return array_map(function (array $row) use ($maxQuality, $minCost, $minDuration): array {
            return [
                'model' => $row['model'],
                'quality_pct' => $maxQuality > 0
                    ? round($row['quality'] / $maxQuality * 100, 1)
                    : 0.0,
                'cost_pct' => $row['cost'] > 0
                    ? round($minCost / $row['cost'] * 100, 1)
                    : 100.0,
                'speed_pct' => $row['duration'] > 0
                    ? round($minDuration / $row['duration'] * 100, 1)
                    : 100.0,
            ];
        }, $data);
    }
}
