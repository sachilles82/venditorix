<?php

namespace App\Livewire\Scripts;

use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Models\Script;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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

        $this->redirect(route('scripts.show', $this->script), navigate: true);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.scripts.edit');
    }
}
