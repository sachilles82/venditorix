<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Charts extends Component
{
    public ?int $selectedRunId = null;

    #[Computed]
    public function availableRuns(): Collection
    {
        return BenchmarkRun::with('scenario')
            ->where('status', BenchmarkRunStatus::Completed)
            ->latest()
            ->get();
    }

    /**
     * Aggregated chart data: one record per model with avg metrics.
     *
     * @return array<int, array{model: string, provider: string, cost: float, duration: int, quality: float, prompt_tokens: int, completion_tokens: int}>
     */
    #[Computed]
    public function chartData(): array
    {
        $query = BenchmarkResult::query()
            ->where('status', BenchmarkResultStatus::Completed);

        if ($this->selectedRunId) {
            $query->where('benchmark_run_id', $this->selectedRunId);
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
                'duration' => (int) round((float) $row->duration),
                'quality' => round((float) $row->quality, 1),
                'prompt_tokens' => (int) round((float) $row->prompt_tokens),
                'completion_tokens' => (int) round((float) $row->completion_tokens),
            ])
            ->sortBy('model')
            ->values()
            ->all();
    }

    /**
     * Overview chart data with metrics normalized to 0-100%.
     * Cost and duration are inverted (lower = better = higher %).
     *
     * @return array<int, array{model: string, quality_pct: float, cost_pct: float, speed_pct: float}>
     */
    #[Computed]
    public function overviewData(): array
    {
        $data = $this->chartData;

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
                    : 0.0,
                'speed_pct' => $row['duration'] > 0
                    ? round($minDuration / $row['duration'] * 100, 1)
                    : 0.0,
            ];
        }, $data);
    }

    public function updatedSelectedRunId(): void
    {
        unset($this->chartData, $this->overviewData);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.charts');
    }
}
