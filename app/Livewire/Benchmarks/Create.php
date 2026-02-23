<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\AiModelPrice;
use App\Models\Belief;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Services\AiProviderService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

    /** @var array<int, string> */
    public array $selectedSizes = ['mittel'];

    // -- Scenario form --
    public ?string $scenarioMode = null;

    public ?int $editingScenarioId = null;

    public string $scenarioName = '';

    public string $speechCategory = 'pos';

    public ?string $speechType = null;

    public ?int $industryId = null;

    public ?int $productId = null;

    public ?int $targetAudienceId = null;

    public string $formality = 'sie';

    public string $customerMood = 'skeptisch';

    /** @var array<int, int> */
    public array $selectedBeliefIds = [];

    public int $exampleCount = 3;

    public string $exampleSize = 'mittel';

    // -- Inline create fields --
    public string $newIndustryName = '';

    public string $newProductName = '';

    public string $newProductDescription = '';

    public string $newTargetAudienceName = '';

    public string $newTargetAudienceRole = 'entscheider';

    public string $newTargetAudienceAgeGroup = '30-39';

    public string $newTargetAudienceDescription = '';

    public string $newBeliefText = '';

    public string $newBeliefScope = 'general';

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

    /** @return EloquentCollection<int, Industry> */
    #[Computed]
    public function industries(): EloquentCollection
    {
        return Industry::availableFor(Auth::user())->orderBy('name')->get();
    }

    /** @return EloquentCollection<int, Product> */
    #[Computed]
    public function products(): EloquentCollection
    {
        if (! $this->industryId) {
            return new EloquentCollection;
        }

        return Product::availableFor(Auth::user())
            ->forIndustry($this->industryId)
            ->orderBy('name')
            ->get();
    }

    /** @return EloquentCollection<int, TargetAudience> */
    #[Computed]
    public function targetAudiences(): EloquentCollection
    {
        return TargetAudience::availableFor(Auth::user())->orderBy('name')->get();
    }

    /** @return EloquentCollection<int, Belief> */
    #[Computed]
    public function generalBeliefs(): EloquentCollection
    {
        return Belief::availableFor(Auth::user())->general()->orderBy('text')->get();
    }

    /** @return EloquentCollection<int, Belief> */
    #[Computed]
    public function industryBeliefs(): EloquentCollection
    {
        if (! $this->industryId) {
            return new EloquentCollection;
        }

        return Belief::availableFor(Auth::user())
            ->forIndustry($this->industryId)
            ->orderBy('text')
            ->get();
    }

    /** @return EloquentCollection<int, Belief> */
    #[Computed]
    public function productBeliefs(): EloquentCollection
    {
        if (! $this->productId) {
            return new EloquentCollection;
        }

        return Belief::availableFor(Auth::user())
            ->forProduct($this->productId)
            ->orderBy('text')
            ->get();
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
