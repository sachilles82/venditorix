<?php

namespace App\Livewire\Benchmarks;

use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::with(['industry', 'product', 'targetAudience'])
            ->orderByDesc('is_seeded')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function recentRuns(): Collection
    {
        return BenchmarkRun::with(['scenario', 'results'])
            ->where('user_id', Auth::id())
            ->latest()
            ->limit(20)
            ->get();
    }

    public function deleteScenario(int $id): void
    {
        $scenario = BenchmarkScenario::findOrFail($id);

        if ($scenario->is_seeded) {
            return;
        }

        $scenario->delete();
        unset($this->scenarios);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index');
    }
}
