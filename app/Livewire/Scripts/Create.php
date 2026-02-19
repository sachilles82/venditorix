<?php

namespace App\Livewire\Scripts;

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Industry;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    public string $name = '';

    public ?int $industryId = null;

    public string $newIndustryName = '';

    public string $product = '';

    public string $targetAudience = '';

    /** @var array<int, string> */
    public array $customerConcerns = [''];

    public int $exampleCount = 3;

    public string $exampleSize = 'mittel';

    /** @return \Illuminate\Database\Eloquent\Collection<int, Industry> */
    #[Computed]
    public function industries(): \Illuminate\Database\Eloquent\Collection
    {
        return Industry::availableFor(Auth::user())->orderBy('name')->get();
    }

    public function addConcern(): void
    {
        $this->customerConcerns[] = '';
    }

    public function removeConcern(int $index): void
    {
        unset($this->customerConcerns[$index]);
        $this->customerConcerns = array_values($this->customerConcerns);

        if (count($this->customerConcerns) === 0) {
            $this->customerConcerns = [''];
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

    public function generate(): void
    {
        $this->customerConcerns = array_values(array_filter(
            array_map('trim', $this->customerConcerns),
            fn (string $c) => $c !== ''
        ));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'industryId' => ['required', 'integer', 'exists:industries,id'],
            'product' => ['required', 'string', 'max:255'],
            'targetAudience' => ['required', 'string', 'max:255'],
            'customerConcerns' => ['required', 'array', 'min:1'],
            'customerConcerns.*' => ['required', 'string', 'max:500'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
            'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
        ]);

        $script = Auth::user()->scripts()->create([
            'name' => $validated['name'],
            'industry_id' => $validated['industryId'],
            'product' => $validated['product'],
            'target_audience' => $validated['targetAudience'],
            'customer_concerns' => $validated['customerConcerns'],
            'status' => ScriptStatus::Generating,
            'ai_provider' => config('ai.default'),
        ]);

        $stage = $script->stages()->create([
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'status' => StageStatus::Generating,
            'example_count' => $validated['exampleCount'],
            'example_size' => $validated['exampleSize'],
        ]);

        GenerateScriptStage::dispatch($stage);

        $this->redirect(route('scripts.show', $script), navigate: true);
    }

    public function render()
    {
        return view('livewire.scripts.create');
    }
}
