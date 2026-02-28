<?php

namespace App\Livewire\Scripts;

use App\Models\ScriptStage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    /** @var array<int, array{model: string, cost: float}> */
    public array $costPerModel = [];

    #[Computed]
    public function scripts(): Collection
    {
        return Auth::user()->scripts()->notBenchmark()->with(['industry', 'product', 'targetAudience', 'stages'])->latest()->get();
    }

    #[Computed]
    public function totalCost(): float
    {
        return (float) ScriptStage::query()
            ->whereHas('script', fn ($q) => $q->where('user_id', Auth::id())->where('is_benchmark', false))
            ->sum('total_cost');
    }

    public function mount(): void
    {
        $this->loadCostPerModel();
    }

    private function loadCostPerModel(): void
    {
        $this->costPerModel = ScriptStage::query()
            ->whereHas('script', fn ($q) => $q->where('user_id', Auth::id())->where('is_benchmark', false))
            ->where('total_cost', '>', 0)
            ->selectRaw('ai_provider, ai_model, SUM(total_cost) as cost')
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
        return view('livewire.scripts.index');
    }
}
