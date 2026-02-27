<?php

namespace App\Livewire\Scripts;

use App\Ai\Agents\ReframeLogicAgent;
use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\PsychologicalLayer;
use App\Enums\SalesTone;
use App\Enums\ScriptStatus;
use App\Enums\SpeechType;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\EmpathyMap;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Services\AiProviderService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    public string $name = '';

    public string $speechCategory = 'telefon';

    public ?string $speechType = null;

    public ?int $industryId = null;

    public string $newIndustryName = '';

    public ?int $productId = null;

    public string $newProductName = '';

    public string $newProductDescription = '';

    public ?int $targetAudienceId = null;

    public string $formality = 'sie';

    public string $customerMood = 'skeptisch';

    public string $salesTone = 'balanced';

    public int $fuchsIntensity = 3;

    public string $newTargetAudienceName = '';

    public string $newTargetAudienceRole = 'entscheider';

    public string $newTargetAudienceAgeGroup = '30-39';

    public string $newTargetAudienceDescription = '';

    /** @var array<int, int> */
    public array $selectedBeliefIds = [];

    public string $newBeliefText = '';

    public string $newBeliefScope = 'general';

    public string $newBeliefReframeLogic = '';

    public int $exampleCount = 3;

    public ?int $empathyMapId = null;

    public ?string $aiProvider = null;

    public ?string $aiModel = null;

    public function mount(): void
    {
        $service = app(AiProviderService::class);
        [$defaultProvider, $defaultModel] = $service->getDefault();
        $this->aiProvider = $defaultProvider;
        $this->aiModel = $defaultModel;
    }

    /** @return array<string, string> */
    #[Computed]
    public function availableProviders(): array
    {
        $result = app(AiProviderService::class)->getActiveProviders()
            ->mapWithKeys(function ($setting) {
                $config = config("ai.providers.{$setting->provider_slug}");

                return $config
                    ? [$setting->provider_slug => $config['label'] ?? $setting->provider_slug]
                    : [];
            })
            ->all();

        if (empty($result)) {
            $default = config('ai.default', 'deepseek');
            $result[$default] = config("ai.providers.{$default}.label", $default);
        }

        return $result;
    }

    /** @return array<string, string> */
    #[Computed]
    public function availableModels(): array
    {
        if (! $this->aiProvider) {
            return [];
        }

        return collect(app(AiProviderService::class)->getModelsForProvider($this->aiProvider))
            ->map(fn (array $config) => $config['label'])
            ->all();
    }

    public function updatedAiProvider(): void
    {
        $this->aiModel = null;
        unset($this->availableModels);
    }

    /** @return Collection<int, Industry> */
    #[Computed]
    public function industries(): Collection
    {
        return Industry::availableFor(Auth::user())->orderBy('name')->get();
    }

    /** @return Collection<int, Product> */
    #[Computed]
    public function products(): Collection
    {
        if (! $this->industryId) {
            return new Collection;
        }

        return Product::availableFor(Auth::user())
            ->forIndustry($this->industryId)
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, TargetAudience> */
    #[Computed]
    public function targetAudiences(): Collection
    {
        return TargetAudience::availableFor(Auth::user())->orderBy('name')->get();
    }

    /** @return Collection<int, EmpathyMap> */
    #[Computed]
    public function empathyMaps(): Collection
    {
        return EmpathyMap::forUser(Auth::id())->orderBy('name')->get();
    }

    /** @return Collection<int, Belief> */
    #[Computed]
    public function generalBeliefs(): Collection
    {
        return Belief::availableFor(Auth::user())->general()->orderBy('text')->get();
    }

    /** @return Collection<int, Belief> */
    #[Computed]
    public function industryBeliefs(): Collection
    {
        if (! $this->industryId) {
            return new Collection;
        }

        return Belief::availableFor(Auth::user())
            ->forIndustry($this->industryId)
            ->orderBy('text')
            ->get();
    }

    /** @return Collection<int, Belief> */
    #[Computed]
    public function productBeliefs(): Collection
    {
        if (! $this->productId) {
            return new Collection;
        }

        return Belief::availableFor(Auth::user())
            ->forProduct($this->productId)
            ->orderBy('text')
            ->get();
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

    public function updatedSpeechCategory(): void
    {
        $this->speechType = null;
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

    public function generate(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'speechType' => ['required', 'string', Rule::enum(SpeechType::class)],
            'formality' => ['required', 'string', Rule::enum(Formality::class)],
            'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
            'salesTone' => ['required', 'string', Rule::enum(SalesTone::class)],
            'fuchsIntensity' => ['required', 'integer', 'min:1', 'max:5'],
            'industryId' => ['required', 'integer', 'exists:industries,id'],
            'productId' => ['required', 'integer', 'exists:products,id'],
            'targetAudienceId' => ['required', 'integer', 'exists:target_audiences,id'],
            'selectedBeliefIds' => ['required', 'array', 'min:1'],
            'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
            'empathyMapId' => ['nullable', 'integer', 'exists:empathy_maps,id'],
            'aiProvider' => ['nullable', 'string'],
            'aiModel' => ['nullable', 'string'],
        ]);

        $script = Auth::user()->scripts()->create([
            'name' => $validated['name'],
            'speech_type' => $validated['speechType'],
            'formality' => $validated['formality'],
            'customer_mood' => $validated['customerMood'],
            'sales_tone' => $validated['salesTone'],
            'fuchs_intensity' => $validated['fuchsIntensity'],
            'industry_id' => $validated['industryId'],
            'product_id' => $validated['productId'],
            'target_audience_id' => $validated['targetAudienceId'],
            'status' => ScriptStatus::Generating,
            'empathy_map_id' => $validated['empathyMapId'] ?? null,
            'ai_provider' => $this->aiProvider ?: config('ai.default'),
            'ai_model' => $this->aiModel,
        ]);

        $script->beliefs()->sync($validated['selectedBeliefIds']);

        $stage = $script->stages()->create([
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'status' => StageStatus::Generating,
            'example_count' => $validated['exampleCount'],
        ]);

        GenerateScriptStage::dispatch($stage);

        $this->redirect(route('scripts.show', $script), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.scripts.create');
    }
}
