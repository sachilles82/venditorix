<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\AiModelPrice;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    public ?int $scenarioId = null;

    /** @var array<int, string> Format: "provider:model" */
    public array $selectedModels = [];

    /** @var array<int, string> */
    public array $selectedSizes = ['mittel'];

    public function mount(): void
    {
        $scenarioId = request()->integer('scenario');
        if ($scenarioId && BenchmarkScenario::where('id', $scenarioId)->exists()) {
            $this->scenarioId = $scenarioId;
        }
    }

    /** @return Collection<int, BenchmarkScenario> */
    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::with(['industry', 'product'])->orderBy('name')->get();
    }

    /**
     * @return array<string, array{label: string, models: array<string, array{label: string, blended_price: float, input_price: float, output_price: float, status: string}>}>
     */
    #[Computed]
    public function availableProviders(): array
    {
        $service = app(AiProviderService::class);
        $providers = [];
        $prices = AiModelPrice::all()->groupBy('provider_slug');

        foreach ($service->getActiveProviders() as $setting) {
            $config = config("ai.providers.{$setting->provider_slug}");
            if (! $config) {
                continue;
            }

            $providerPrices = $prices->get($setting->provider_slug, collect())->keyBy('model_slug');
            $models = [];

            foreach ($config['models'] ?? [] as $modelSlug => $modelConfig) {
                $dbPrice = $providerPrices->get($modelSlug);
                $inputPrice = $dbPrice ? (float) $dbPrice->input_price_per_1m : 0;
                $outputPrice = $dbPrice ? (float) $dbPrice->output_price_per_1m : 0;

                $models["{$setting->provider_slug}:{$modelSlug}"] = [
                    'label' => $modelConfig['label'] ?? $modelSlug,
                    'input_price' => $inputPrice,
                    'output_price' => $outputPrice,
                    'blended_price' => round((3 * $inputPrice + $outputPrice) / 4, 4),
                    'status' => $modelConfig['status'] ?? 'current',
                ];
            }

            $providers[$setting->provider_slug] = [
                'label' => $config['label'] ?? $setting->provider_slug,
                'models' => $models,
            ];
        }

        return $providers;
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function selectedScenarioKernel(): ?array
    {
        if (! $this->scenarioId) {
            return null;
        }

        return BenchmarkScenario::find($this->scenarioId)?->empathy_kernel_fixture;
    }

    public function toggleSize(string $size): void
    {
        if (in_array($size, $this->selectedSizes)) {
            $this->selectedSizes = array_values(array_diff($this->selectedSizes, [$size]));
        } else {
            $this->selectedSizes[] = $size;
        }
    }

    public function toggleModel(string $key): void
    {
        if (in_array($key, $this->selectedModels)) {
            $this->selectedModels = array_values(array_diff($this->selectedModels, [$key]));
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
            'selectedSizes' => ['required', 'array', 'min:1'],
            'selectedSizes.*' => ['string', 'in:kurz,mittel,lang'],
        ]);

        $run = BenchmarkRun::create([
            'benchmark_scenario_id' => $this->scenarioId,
            'status' => BenchmarkRunStatus::Pending,
            'selected_sizes' => $this->selectedSizes,
        ]);

        foreach ($this->selectedModels as $modelKey) {
            [$provider, $model] = explode(':', $modelKey, 2);

            foreach ($this->selectedSizes as $size) {
                BenchmarkResult::create([
                    'benchmark_run_id' => $run->id,
                    'ai_provider' => $provider,
                    'ai_model' => $model,
                    'example_size' => $size,
                    'status' => BenchmarkResultStatus::Pending,
                ]);
            }
        }

        $this->redirect(route('benchmarks.show', $run), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.create');
    }
}
