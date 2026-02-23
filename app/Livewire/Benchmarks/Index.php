<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkEvaluation;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'runs';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $scenarioFilter = '';

    #[Url]
    public int $perPage = 10;

    public string $sortBy = 'created_at';

    public string $sortDirection = 'desc';

    /** @var array<int, array{model: string, cost: float}> */
    public array $costPerModel = [];

    public string $costChartHeading = '';

    public int $selectedRunId = 0;

    public string $selectedRunLabel = '';

    public function sort(string $column): void
    {
        $allowed = ['created_at', 'scenario', 'results_count', 'results_sum_total_cost', 'status'];

        if (! in_array($column, $allowed)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedScenarioFilter(): void
    {
        $this->resetPage();
        $this->selectedRunId = 0;
        $this->selectedRunLabel = '';
        $this->loadCostPerModel();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 20, 50])) {
            $this->perPage = 10;
        }

        $this->resetPage();
    }

    #[Computed]
    public function runs(): LengthAwarePaginator
    {
        return BenchmarkRun::query()
            ->with('scenario')
            ->withCount('results')
            ->withSum('results', 'total_cost')
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->scenarioFilter, fn ($query) => $query->where('benchmark_scenario_id', $this->scenarioFilter))
            ->tap(fn ($query) => $this->sortBy === 'scenario'
                ? $query->orderBy(
                    BenchmarkScenario::select('name')
                        ->whereColumn('benchmark_scenarios.id', 'benchmark_runs.benchmark_scenario_id'),
                    $this->sortDirection
                )
                : $query->orderBy($this->sortBy, $this->sortDirection)
            )
            ->paginate($this->perPage);
    }

    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::query()
            ->whereHas('runs')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function totalRunsExist(): bool
    {
        return BenchmarkRun::exists();
    }

    #[Computed]
    public function totalCost(): float
    {
        return (float) BenchmarkResult::query()
            ->when($this->selectedRunId, fn ($query) => $query->where('benchmark_run_id', $this->selectedRunId))
            ->when(! $this->selectedRunId && $this->scenarioFilter, fn ($query) => $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
            ->sum('total_cost');
    }

    /** @return array<string, float> model label => total cost */
    #[Computed]
    public function evaluationCostBreakdown(): array
    {
        return BenchmarkEvaluation::query()
            ->when($this->selectedRunId, fn ($query) => $query->whereHas('result', fn ($q) => $q->where('benchmark_run_id', $this->selectedRunId)))
            ->when(! $this->selectedRunId && $this->scenarioFilter, fn ($query) => $query->whereHas('result.run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
            ->selectRaw('provider, model, SUM(cost) as total_cost')
            ->groupBy('provider', 'model')
            ->get()
            ->mapWithKeys(fn ($row) => [
                config("ai.providers.{$row->provider}.models.{$row->model}.label", $row->model) => round((float) $row->total_cost, 4),
            ])
            ->all();
    }

    #[Computed]
    public function totalEvaluationCost(): float
    {
        return array_sum($this->evaluationCostBreakdown);
    }

    public function showRunCost(int $runId): void
    {
        $this->selectedRunId = $runId;
        $this->loadCostPerModel();
    }

    public function clearRunCost(): void
    {
        $this->selectedRunId = 0;
        $this->selectedRunLabel = '';
        $this->loadCostPerModel();
    }

    public function mount(): void
    {
        $this->loadCostPerModel();
    }

    private function loadCostPerModel(): void
    {
        $query = BenchmarkResult::query()
            ->where('status', BenchmarkResultStatus::Completed)
            ->where('total_cost', '>', 0);

        if ($this->selectedRunId) {
            $run = BenchmarkRun::with('scenario')->find($this->selectedRunId);

            if ($run) {
                $label = $run->scenario->name.' — '.$run->created_at->format('d.m.Y H:i');
                $this->costChartHeading = __('Kosten').' — '.$label;
                $this->selectedRunLabel = $label;
            } else {
                $this->costChartHeading = __('Kosten pro Modell (Ø)');
                $this->selectedRunLabel = '';
            }

            $query->where('benchmark_run_id', $this->selectedRunId)
                ->selectRaw('ai_provider, ai_model, SUM(total_cost) as cost')
                ->groupBy('ai_provider', 'ai_model');
        } else {
            $this->costChartHeading = __('Kosten pro Modell (Ø)');
            $this->selectedRunLabel = '';

            $query->when($this->scenarioFilter, fn ($q) => $q->whereHas('run', fn ($r) => $r->where('benchmark_scenario_id', $this->scenarioFilter)))
                ->selectRaw('ai_provider, ai_model, AVG(total_cost) as cost')
                ->groupBy('ai_provider', 'ai_model');
        }

        $this->costPerModel = $query
            ->get()
            ->map(fn ($row) => [
                'model' => config("ai.providers.{$row->ai_provider}.models.{$row->ai_model}.label", $row->ai_model),
                'cost' => round((float) $row->cost, 4),
            ])
            ->sortByDesc('cost')
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index', [
            'runs' => $this->runs,
        ]);
    }
}
