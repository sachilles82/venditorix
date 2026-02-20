<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    /** @var array<int> */
    public array $selectedModels = [];

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        abort_unless($benchmarkRun->user_id === Auth::id(), 403);
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
        $this->selectedModels = $this->results->pluck('id')->all();
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->orderBy('total_cost')
            ->get();
    }

    #[Computed]
    public function selectedResults(): Collection
    {
        return $this->results->filter(
            fn (BenchmarkResult $r) => in_array($r->id, $this->selectedModels)
        );
    }

    /**
     * @return array{tokens: int|null, cost: string|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->selectedResults->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $completed->min('total_cost'),
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    public function toggleModel(int $resultId): void
    {
        if (in_array($resultId, $this->selectedModels)) {
            $this->selectedModels = array_values(array_diff($this->selectedModels, [$resultId]));
        } else {
            $this->selectedModels[] = $resultId;
        }

        unset($this->selectedResults, $this->bestValues);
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
        unset($this->results, $this->selectedResults);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
