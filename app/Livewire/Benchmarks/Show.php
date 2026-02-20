<?php

namespace App\Livewire\Benchmarks;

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
        return $this->benchmarkRun->results()->orderBy('ai_provider')->orderBy('ai_model')->get();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
