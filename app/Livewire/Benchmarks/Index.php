<?php

namespace App\Livewire\Benchmarks;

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

    public function sort(string $column): void
    {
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
        $this->loadCostPerModel();
    }

    public function updatedPerPage(): void
    {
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
            ->when($this->scenarioFilter, fn ($query) => $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
            ->sum('total_cost');
    }

    public function mount(): void
    {
        $this->loadCostPerModel();
    }

    private function loadCostPerModel(): void
    {
        $this->costPerModel = BenchmarkResult::query()
            ->where('status', \App\Enums\BenchmarkResultStatus::Completed)
            ->when($this->scenarioFilter, fn ($query) => $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
            ->where('total_cost', '>', 0)
            ->selectRaw('ai_provider, ai_model, AVG(total_cost) as cost')
            ->groupBy('ai_provider', 'ai_model')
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
