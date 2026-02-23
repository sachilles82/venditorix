<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BeliefScope;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SpeechType;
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
use Illuminate\Validation\Rule;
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

    public function openCreateScenario(): void
    {
        $this->resetScenarioForm();
        $this->scenarioMode = 'create';
        $this->modal('scenario-form')->show();
    }

    public function editScenario(int $id): void
    {
        $this->loadScenarioIntoForm($id);
        $this->scenarioMode = 'edit';
        $this->editingScenarioId = $id;
        $this->modal('scenario-form')->show();
    }

    public function copyScenario(int $id): void
    {
        $this->loadScenarioIntoForm($id);
        $this->scenarioMode = 'copy';
        $this->editingScenarioId = null;
        $this->scenarioName = 'Kopie von '.$this->scenarioName;
        $this->modal('scenario-form')->show();
    }

    public function saveScenario(): void
    {
        $validated = $this->validate([
            'scenarioName' => ['required', 'string', 'max:255'],
            'speechType' => ['required', 'string', Rule::enum(SpeechType::class)],
            'industryId' => ['required', 'integer', 'exists:industries,id'],
            'productId' => ['nullable', 'integer', 'exists:products,id'],
            'targetAudienceId' => ['nullable', 'integer', 'exists:target_audiences,id'],
            'formality' => ['required', 'string', Rule::enum(Formality::class)],
            'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
            'selectedBeliefIds' => ['required', 'array', 'min:1'],
            'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
            'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
        ]);

        $data = [
            'name' => $validated['scenarioName'],
            'speech_type' => $validated['speechType'],
            'industry_id' => $validated['industryId'],
            'product_id' => $validated['productId'],
            'target_audience_id' => $validated['targetAudienceId'],
            'formality' => $validated['formality'],
            'customer_mood' => $validated['customerMood'],
            'example_count' => $validated['exampleCount'],
            'example_size' => $validated['exampleSize'],
            'is_seeded' => false,
        ];

        if ($this->scenarioMode === 'edit' && $this->editingScenarioId) {
            $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);
            $scenario->update($data);
        } else {
            $scenario = BenchmarkScenario::create($data);
        }

        $scenario->beliefs()->sync($validated['selectedBeliefIds']);

        $this->scenarioId = $scenario->id;
        unset($this->scenarios);
        $this->modal('scenario-form')->close();
        $this->resetScenarioForm();
    }

    public function deleteScenario(): void
    {
        if (! $this->editingScenarioId) {
            return;
        }

        $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);

        if ($scenario->is_seeded) {
            return;
        }

        $scenario->beliefs()->detach();
        $scenario->delete();

        if ($this->scenarioId === $this->editingScenarioId) {
            $this->scenarioId = null;
        }

        unset($this->scenarios);
        $this->modal('scenario-form')->close();
        $this->modal('delete-scenario-confirm')->close();
        $this->resetScenarioForm();
    }

    public function updatedSpeechCategory(): void
    {
        $this->speechType = null;
    }

    public function updatedIndustryId(): void
    {
        $this->productId = null;
        unset($this->products);

        $generalBeliefIds = Belief::availableFor(Auth::user())
            ->general()
            ->pluck('id')
            ->all();

        $this->selectedBeliefIds = array_values(array_filter(
            $this->selectedBeliefIds,
            fn (int $id) => in_array($id, $generalBeliefIds),
        ));

        unset($this->industryBeliefs);
        unset($this->productBeliefs);
    }

    public function updatedProductId(): void
    {
        $productBeliefIds = $this->productBeliefs->pluck('id')->all();

        $this->selectedBeliefIds = array_values(array_filter(
            $this->selectedBeliefIds,
            fn (int $id) => ! in_array($id, $productBeliefIds),
        ));

        unset($this->productBeliefs);
    }

    public function toggleBelief(int $id): void
    {
        if (in_array($id, $this->selectedBeliefIds)) {
            $this->selectedBeliefIds = array_values(array_filter(
                $this->selectedBeliefIds,
                fn (int $beliefId) => $beliefId !== $id,
            ));
        } else {
            $this->selectedBeliefIds[] = $id;
        }
    }

    public function createIndustry(): void
    {
        $validated = $this->validate([
            'newIndustryName' => ['required', 'string', 'max:255'],
        ]);

        $industry = Industry::firstOrCreate([
            'name' => $validated['newIndustryName'],
            'user_id' => Auth::id(),
        ]);

        $this->industryId = $industry->id;
        $this->newIndustryName = '';
        unset($this->industries);

        $this->modal('create-industry')->close();
    }

    public function createProduct(): void
    {
        $validated = $this->validate([
            'newProductName' => ['required', 'string', 'max:255'],
            'newProductDescription' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::firstOrCreate(
            [
                'name' => $validated['newProductName'],
                'industry_id' => $this->industryId,
                'user_id' => Auth::id(),
            ],
            ['description' => $validated['newProductDescription'] ?: null],
        );

        $this->productId = $product->id;
        $this->newProductName = '';
        $this->newProductDescription = '';
        unset($this->products);

        $this->modal('create-product')->close();
    }

    public function createTargetAudience(): void
    {
        $validated = $this->validate([
            'newTargetAudienceName' => ['required', 'string', 'max:255'],
            'newTargetAudienceRole' => ['required', 'string', 'in:entscheider,beeinflusser,nutzer'],
            'newTargetAudienceAgeGroup' => ['required', 'string', 'in:18-29,30-39,40-49,50-59,60+'],
            'newTargetAudienceDescription' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetAudience = TargetAudience::firstOrCreate(
            [
                'name' => $validated['newTargetAudienceName'],
                'user_id' => Auth::id(),
            ],
            [
                'role' => $validated['newTargetAudienceRole'],
                'age_group' => $validated['newTargetAudienceAgeGroup'],
                'description' => $validated['newTargetAudienceDescription'] ?: null,
            ],
        );

        $this->targetAudienceId = $targetAudience->id;
        $this->newTargetAudienceName = '';
        $this->newTargetAudienceRole = 'entscheider';
        $this->newTargetAudienceAgeGroup = '30-39';
        $this->newTargetAudienceDescription = '';
        unset($this->targetAudiences);

        $this->modal('create-target-audience')->close();
    }

    public function createBelief(): void
    {
        $this->validate([
            'newBeliefText' => ['required', 'string', 'max:500'],
        ]);

        $scope = BeliefScope::from($this->newBeliefScope);

        $belief = Belief::create([
            'text' => $this->newBeliefText,
            'scope' => $scope,
            'industry_id' => in_array($scope, [BeliefScope::Industry, BeliefScope::Product]) ? $this->industryId : null,
            'product_id' => $scope === BeliefScope::Product ? $this->productId : null,
            'user_id' => Auth::id(),
        ]);

        $this->selectedBeliefIds[] = $belief->id;
        $this->newBeliefText = '';
        $this->newBeliefScope = 'general';

        if ($scope === BeliefScope::General) {
            unset($this->generalBeliefs);
        } elseif ($scope === BeliefScope::Industry) {
            unset($this->industryBeliefs);
        } else {
            unset($this->productBeliefs);
        }

        $this->modal('create-belief')->close();
    }

    private function loadScenarioIntoForm(int $id): void
    {
        $scenario = BenchmarkScenario::with('beliefs')->findOrFail($id);

        $this->scenarioName = $scenario->name;
        $this->speechType = $scenario->speech_type->value;
        $this->speechCategory = $scenario->speech_type->category();
        $this->industryId = $scenario->industry_id;
        $this->productId = $scenario->product_id;
        $this->targetAudienceId = $scenario->target_audience_id;
        $this->formality = $scenario->formality->value;
        $this->customerMood = $scenario->customer_mood->value;
        $this->selectedBeliefIds = $scenario->beliefs->pluck('id')->all();
        $this->exampleCount = $scenario->example_count;
        $this->exampleSize = $scenario->example_size->value;
    }

    private function resetScenarioForm(): void
    {
        $this->scenarioMode = null;
        $this->editingScenarioId = null;
        $this->scenarioName = '';
        $this->speechCategory = 'pos';
        $this->speechType = null;
        $this->industryId = null;
        $this->productId = null;
        $this->targetAudienceId = null;
        $this->formality = 'sie';
        $this->customerMood = 'skeptisch';
        $this->selectedBeliefIds = [];
        $this->exampleCount = 3;
        $this->exampleSize = 'mittel';
        $this->newIndustryName = '';
        $this->newProductName = '';
        $this->newProductDescription = '';
        $this->newTargetAudienceName = '';
        $this->newTargetAudienceRole = 'entscheider';
        $this->newTargetAudienceAgeGroup = '30-39';
        $this->newTargetAudienceDescription = '';
        $this->newBeliefText = '';
        $this->newBeliefScope = 'general';
    }

    public function render(): View
    {
        return view('livewire.benchmarks.create');
    }
}
