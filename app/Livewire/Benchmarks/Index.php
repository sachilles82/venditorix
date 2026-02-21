<?php

namespace App\Livewire\Benchmarks;

use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function recentRuns(): Collection
    {
        return BenchmarkRun::with(['scenario', 'results'])
            ->latest()
            ->limit(20)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index');
    }
}
