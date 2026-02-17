<?php

namespace App\Livewire\Scripts;

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Create extends Component
{
    public string $name = '';

    public string $industry = '';

    public string $product = '';

    public string $targetAudience = '';

    public string $customerConcerns = '';

    public function generate(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'targetAudience' => ['required', 'string', 'max:255'],
            'customerConcerns' => ['required', 'string'],
        ]);

        $concerns = array_filter(
            array_map('trim', explode("\n", $validated['customerConcerns']))
        );

        $script = Auth::user()->scripts()->create([
            'name' => $validated['name'],
            'industry' => $validated['industry'],
            'product' => $validated['product'],
            'target_audience' => $validated['targetAudience'],
            'customer_concerns' => array_values($concerns),
            'status' => ScriptStatus::Generating,
            'ai_provider' => config('ai.default'),
        ]);

        $stage = $script->stages()->create([
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'status' => StageStatus::Generating,
        ]);

        GenerateScriptStage::dispatch($stage);

        $this->redirect(route('scripts.show', $script), navigate: true);
    }

    public function render()
    {
        return view('livewire.scripts.create');
    }
}
