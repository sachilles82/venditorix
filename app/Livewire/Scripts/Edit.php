<?php

namespace App\Livewire\Scripts;

use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\PsychologicalLayer;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Edit extends Component
{
    public Script $script;

    public string $name = '';

    public string $speechCategory = '';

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

    public string $newIndustryName = '';

    public string $newProductName = '';

    public string $newProductDescription = '';

    public string $newTargetAudienceName = '';

    public string $newTargetAudienceRole = 'entscheider';

    public string $newTargetAudienceAgeGroup = '30-39';

    public string $newTargetAudienceDescription = '';

    public string $newBeliefText = '';

    public string $newBeliefScope = 'general';

    public ?int $originalIndustryId = null;

    public ?int $originalProductId = null;

    public ?int $originalTargetAudienceId = null;

    public string $originalFormality = '';

    public string $originalCustomerMood = '';

    /** @var array<int, int> */
    public array $originalBeliefIds = [];

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);

        $this->script = $script->load(['industry', 'product', 'targetAudience', 'beliefs']);

        $this->name = $script->name;
        $this->speechType = $script->speech_type->value;
        $this->speechCategory = $script->speech_type->category();
        $this->industryId = $script->industry_id;
        $this->productId = $script->product_id;
        $this->targetAudienceId = $script->target_audience_id;
        $this->formality = $script->formality->value;
        $this->customerMood = $script->customer_mood->value;
        $this->selectedBeliefIds = $script->beliefs->pluck('id')->all();

        $latestStage = $script->stages()->latest('stage_number')->first();
        $this->exampleCount = $latestStage?->example_count ?? 3;
        $this->exampleSize = $latestStage?->example_size?->value ?? 'mittel';

        $this->originalIndustryId = $this->industryId;
        $this->originalProductId = $this->productId;
        $this->originalTargetAudienceId = $this->targetAudienceId;
        $this->originalFormality = $this->formality;
        $this->originalCustomerMood = $this->customerMood;
        $this->originalBeliefIds = $this->selectedBeliefIds;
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

        $belief = Belief::create([
            'text' => $this->newBeliefText,
            'scope' => $scope,
            'psychological_layer' => self::mapScopeToLayer($scope),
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

    public function update(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'formality' => ['required', 'string', Rule::enum(Formality::class)],
            'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
            'industryId' => ['required', 'integer', 'exists:industries,id'],
            'productId' => ['required', 'integer', 'exists:products,id'],
            'targetAudienceId' => ['required', 'integer', 'exists:target_audiences,id'],
            'selectedBeliefIds' => ['required', 'array', 'min:1'],
            'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
            'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
        ]);

        $this->script->update([
            'name' => $validated['name'],
            'formality' => $validated['formality'],
            'customer_mood' => $validated['customerMood'],
            'industry_id' => $validated['industryId'],
            'product_id' => $validated['productId'],
            'target_audience_id' => $validated['targetAudienceId'],
        ]);

        $this->script->beliefs()->sync($validated['selectedBeliefIds']);

        $hasAiRelevantChanges = $this->hasAiRelevantChanges($validated);
        $hasExistingStages = $this->script->stages()->whereIn('status', [
            StageStatus::Generated->value,
            StageStatus::Edited->value,
        ])->exists();

        if ($hasAiRelevantChanges && $hasExistingStages) {
            $this->modal('regenerate-confirm')->show();

            return;
        }

        $this->redirect(route('scripts.show', $this->script), navigate: true);
    }

    public function regenerateAndRedirect(): void
    {
        $stages = $this->script->stages()
            ->whereIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
            ->get();

        foreach ($stages as $stage) {
            $stage->blocks()->delete();
            $stage->update([
                'status' => StageStatus::Generating,
                'generated_text' => null,
            ]);

            GenerateScriptStage::dispatch($stage);
        }

        $this->redirect(route('scripts.show', $this->script), navigate: true);
    }

    public function skipRegenerateAndRedirect(): void
    {
        $this->redirect(route('scripts.show', $this->script), navigate: true);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function hasAiRelevantChanges(array $validated): bool
    {
        $sortedOriginalBeliefs = $this->originalBeliefIds;
        sort($sortedOriginalBeliefs);
        $sortedNewBeliefs = $validated['selectedBeliefIds'];
        sort($sortedNewBeliefs);

        return $validated['industryId'] !== $this->originalIndustryId
            || $validated['productId'] !== $this->originalProductId
            || $validated['targetAudienceId'] !== $this->originalTargetAudienceId
            || $validated['formality'] !== $this->originalFormality
            || $validated['customerMood'] !== $this->originalCustomerMood
            || $sortedNewBeliefs !== $sortedOriginalBeliefs;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.scripts.edit');
    }
}
