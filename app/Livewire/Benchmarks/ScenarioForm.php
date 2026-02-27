<?php

namespace App\Livewire\Benchmarks;

use App\Ai\Agents\ReframeLogicAgent;
use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\CustomerNeed;
use App\Enums\Formality;
use App\Enums\PsychologicalLayer;
use App\Enums\SalesTone;
use App\Enums\SpeechType;
use App\Models\Belief;
use App\Models\BenchmarkScenario;
use App\Models\EmpathyMap;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Services\EmpathyKernelBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ScenarioForm extends Component
{
    public string $scenarioMode = 'create';

    public ?int $editingScenarioId = null;

    public string $scenarioName = '';

    public string $speechCategory = 'pos';

    public ?string $speechType = null;

    public ?int $industryId = null;

    public ?int $productId = null;

    public ?int $targetAudienceId = null;

    public ?int $empathyMapId = null;

    public string $formality = 'sie';

    public string $customerMood = 'skeptisch';

    public string $salesTone = 'balanced';

    public ?string $customerNeed = null;

    /** @var array<int, int> */
    public array $selectedBeliefIds = [];

    public int $exampleCount = 3;

    public string $exampleSize = 'mittel';

    public int $fuchsIntensity = 3;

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

    public string $newBeliefReframeLogic = '';

    public function mount(?BenchmarkScenario $scenario = null): void
    {
        $routeName = request()->route()->getName();

        if ($routeName === 'benchmarks.scenarios.edit' && $scenario?->exists) {
            $this->scenarioMode = 'edit';
            $this->editingScenarioId = $scenario->id;
            $this->loadScenarioIntoForm($scenario);
        } elseif ($routeName === 'benchmarks.scenarios.copy' && $scenario?->exists) {
            $this->scenarioMode = 'copy';
            $this->loadScenarioIntoForm($scenario);
            $this->scenarioName = 'Kopie von '.$this->scenarioName;
        }
    }

    #[Computed]
    public function editingScenario(): ?BenchmarkScenario
    {
        if (! $this->editingScenarioId) {
            return null;
        }

        return BenchmarkScenario::find($this->editingScenarioId);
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

    /** @return EloquentCollection<int, EmpathyMap> */
    #[Computed]
    public function empathyMaps(): EloquentCollection
    {
        return EmpathyMap::query()
            ->where(function ($q) {
                $q->forUser(Auth::id())
                    ->orWhere(fn ($q2) => $q2->templatesFor(Auth::id()));
            })
            ->orderBy('name')
            ->get();
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function kernelPreview(): ?array
    {
        if (! $this->empathyMapId) {
            return null;
        }

        $map = EmpathyMap::find($this->empathyMapId);
        if (! $map) {
            return null;
        }

        $kernel = app(EmpathyKernelBuilder::class)->build($map);

        return [
            'fears' => $kernel->fears,
            'longings' => $kernel->longings,
            'mirrorTokens' => $kernel->mirrorTokens,
            'throughline' => $kernel->throughline,
        ];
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
            'salesTone' => ['required', 'string', Rule::enum(SalesTone::class)],
            'customerNeed' => ['nullable', 'string', Rule::enum(CustomerNeed::class)],
            'selectedBeliefIds' => ['required', 'array', 'min:1'],
            'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
            'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
            'fuchsIntensity' => ['required', 'integer', 'min:1', 'max:5'],
            'empathyMapId' => ['required', 'integer', 'exists:empathy_maps,id'],
        ]);

        $data = [
            'name' => $validated['scenarioName'],
            'speech_type' => $validated['speechType'],
            'industry_id' => $validated['industryId'],
            'product_id' => $validated['productId'],
            'target_audience_id' => $validated['targetAudienceId'],
            'formality' => $validated['formality'],
            'customer_mood' => $validated['customerMood'],
            'sales_tone' => $validated['salesTone'],
            'customer_need' => $validated['customerNeed'],
            'empathy_map_id' => $validated['empathyMapId'],
            'example_count' => $validated['exampleCount'],
            'example_size' => $validated['exampleSize'],
            'fuchs_intensity' => $validated['fuchsIntensity'],
            'is_seeded' => false,
        ];

        if ($this->scenarioMode === 'edit' && $this->editingScenarioId) {
            $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);
            $scenario->update($data);
        } else {
            $scenario = BenchmarkScenario::create($data);
        }

        $scenario->beliefs()->sync($validated['selectedBeliefIds']);

        $empathyMap = EmpathyMap::findOrFail($validated['empathyMapId']);
        $kernel = app(EmpathyKernelBuilder::class)->build($empathyMap);
        $scenario->update(['empathy_kernel_fixture' => $kernel->toArray()]);

        $this->redirect(route('benchmarks.create', ['scenario' => $scenario->id]), navigate: true);
    }

    public function rebuildKernel(): void
    {
        if ($this->scenarioMode !== 'edit' || ! $this->editingScenarioId || ! $this->empathyMapId) {
            return;
        }

        $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);
        $map = EmpathyMap::findOrFail($this->empathyMapId);
        $kernel = app(EmpathyKernelBuilder::class)->build($map);
        $scenario->update(['empathy_kernel_fixture' => $kernel->toArray()]);

        unset($this->kernelPreview);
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

        $this->redirect(route('benchmarks.create'), navigate: true);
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

        $reframeLogic = null;
        if ($this->newBeliefReframeLogic) {
            $reframeLogic = [
                'folk_rule' => $this->newBeliefReframeLogic,
                'reframe_version' => 'v1',
            ];
        }

        $belief = Belief::create([
            'text' => $this->newBeliefText,
            'scope' => $scope,
            'psychological_layer' => self::mapScopeToLayer($scope),
            'positive_reframe_logic' => $reframeLogic,
            'industry_id' => in_array($scope, [BeliefScope::Industry, BeliefScope::Product]) ? $this->industryId : null,
            'product_id' => $scope === BeliefScope::Product ? $this->productId : null,
            'user_id' => Auth::id(),
        ]);

        $this->selectedBeliefIds[] = $belief->id;
        $this->newBeliefText = '';
        $this->newBeliefScope = 'general';
        $this->newBeliefReframeLogic = '';

        if ($scope === BeliefScope::General) {
            unset($this->generalBeliefs);
        } elseif ($scope === BeliefScope::Industry) {
            unset($this->industryBeliefs);
        } else {
            unset($this->productBeliefs);
        }

        $this->modal('create-belief')->close();
    }

    public function suggestReframeLogic(): void
    {
        $this->validate([
            'newBeliefText' => ['required', 'string', 'min:5'],
        ]);

        $agent = new ReframeLogicAgent($this->newBeliefText);
        $response = $agent->prompt($this->newBeliefText);

        $this->newBeliefReframeLogic = $response['folk_rule'] ?? '';
    }

    private static function mapScopeToLayer(BeliefScope $scope): PsychologicalLayer
    {
        return match ($scope) {
            BeliefScope::General => PsychologicalLayer::Environment,
            BeliefScope::Industry => PsychologicalLayer::Experience,
            BeliefScope::Product => PsychologicalLayer::Values,
        };
    }

    private function loadScenarioIntoForm(BenchmarkScenario $scenario): void
    {
        $scenario->loadMissing('beliefs');

        $this->scenarioName = $scenario->name;
        $this->speechType = $scenario->speech_type->value;
        $this->speechCategory = $scenario->speech_type->category();
        $this->industryId = $scenario->industry_id;
        $this->productId = $scenario->product_id;
        $this->targetAudienceId = $scenario->target_audience_id;
        $this->formality = $scenario->formality->value;
        $this->customerMood = $scenario->customer_mood->value;
        $this->salesTone = $scenario->sales_tone->value;
        $this->selectedBeliefIds = $scenario->beliefs->pluck('id')->all();
        $this->exampleCount = $scenario->example_count;
        $this->exampleSize = $scenario->example_size->value;
        $this->fuchsIntensity = $scenario->fuchs_intensity;
        $this->customerNeed = $scenario->customer_need?->value;
        $this->empathyMapId = $scenario->empathy_map_id;
    }

    public function render(): View
    {
        return view('livewire.benchmarks.scenario-form');
    }
}
