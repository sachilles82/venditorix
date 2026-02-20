<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    public ?int $scenarioId = null;

    /** @var array<int, string> Format: "provider:model" */
    public array $selectedModels = [];

    /** @return Collection<int, BenchmarkScenario> */
    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::with(['industry'])->orderBy('name')->get();
    }

    /**
     * @return array<string, array{label: string, models: array<string, string>}>
     */
    #[Computed]
    public function availableProviders(): array
    {
        $service = app(AiProviderService::class);
        $providers = [];

        foreach ($service->getActiveProviders() as $setting) {
            $config = config("ai.providers.{$setting->provider_slug}");
            if (! $config) {
                continue;
            }

            $models = [];
            foreach ($config['models'] ?? [] as $modelSlug => $modelConfig) {
                $models["{$setting->provider_slug}:{$modelSlug}"] = $modelConfig['label'] ?? $modelSlug;
            }

            $providers[$setting->provider_slug] = [
                'label' => $config['label'] ?? $setting->provider_slug,
                'models' => $models,
            ];
        }

        return $providers;
    }

    public function toggleModel(string $key): void
    {
        if (in_array($key, $this->selectedModels)) {
            $this->selectedModels = array_values(array_filter(
                $this->selectedModels,
                fn (string $k) => $k !== $key,
            ));
        } else {
            $this->selectedModels[] = $key;
        }
    }

    public function startBenchmark(): void
    {
        $this->validate([
            'scenarioId' => ['required', 'integer', 'exists:benchmark_scenarios,id'],
            'selectedModels' => ['required', 'array', 'min:1'],
            'selectedModels.*' => ['string'],
        ]);

        $scenario = BenchmarkScenario::with(['beliefs', 'industry', 'product', 'targetAudience'])->findOrFail($this->scenarioId);

        $run = BenchmarkRun::create([
            'user_id' => Auth::id(),
            'benchmark_scenario_id' => $scenario->id,
            'status' => BenchmarkRunStatus::Pending,
        ]);

        foreach ($this->selectedModels as $modelKey) {
            [$provider, $model] = explode(':', $modelKey, 2);

            $result = BenchmarkResult::create([
                'benchmark_run_id' => $run->id,
                'ai_provider' => $provider,
                'ai_model' => $model,
                'status' => BenchmarkResultStatus::Pending,
            ]);

            RunBenchmarkModel::dispatch($result, $scenario);
        }

        $this->redirect(route('benchmarks.show', $run), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.create');
    }
}
