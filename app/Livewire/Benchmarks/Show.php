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

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        abort_unless($benchmarkRun->user_id === Auth::id(), 403);
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->orderBy('total_cost')
            ->get();
    }

    /**
     * @return array{tokens: int|null, cost: string|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->results->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $completed->min('total_cost'),
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    public function rateResult(int $resultId, float $rating): void
    {
        $result = BenchmarkResult::find($resultId);

        if (! $result || $result->benchmark_run_id !== $this->benchmarkRun->id) {
            return;
        }

        $validRatings = [0.5, 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0];
        if (! in_array($rating, $validRatings, true)) {
            return;
        }

        $result->update(['user_rating' => $rating]);
        unset($this->results);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
