<?php

namespace App\Livewire\EmpathyMaps;

use App\Livewire\EmpathyMaps\Concerns\HasWizardSteps;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class Edit extends Component
{
    use HasWizardSteps;

    public EmpathyMap $empathyMap;

    public function mount(EmpathyMap $empathyMap): void
    {
        if ($empathyMap->user_id !== Auth::id()) {
            abort(403);
        }

        $this->empathyMap = $empathyMap;
        $this->name = $empathyMap->name;
        $this->persona_name = $empathyMap->persona_name;
        $this->age_range = $empathyMap->age_range ?? '';
        $this->product = $empathyMap->product ?? '';
        $this->market = $empathyMap->market ?? '';
        $this->buying_stage = $empathyMap->buying_stage?->value ?? 'erstinformation';
        $this->data_sources = $empathyMap->data_sources ?? '';
        $this->trust = $empathyMap->trust;
        $this->price_focus = $empathyMap->price_focus;
        $this->risk_aversion = $empathyMap->risk_aversion;
        $this->advice_need = $empathyMap->advice_need;
        $this->sees = $empathyMap->sees ?? [];
        $this->hears = $empathyMap->hears ?? [];
        $this->says_does = $empathyMap->says_does ?? [];
        $this->thinks_feels = $empathyMap->thinks_feels ?? [];
        $this->pains = $empathyMap->pains ?? [];
        $this->gains = $empathyMap->gains ?? [];
        $this->barriers = $empathyMap->barriers ?? [];
        $this->decision_criteria = $empathyMap->decision_criteria ?? [];
        $this->custom_notes = $empathyMap->custom_notes ?? '';
    }

    public function save(): void
    {
        $this->validateStep();

        $this->empathyMap->update([
            'name' => $this->name,
            'persona_name' => $this->persona_name,
            'age_range' => $this->age_range ?: null,
            'product' => $this->product ?: null,
            'market' => $this->market ?: null,
            'buying_stage' => $this->buying_stage,
            'data_sources' => $this->data_sources ?: null,
            'trust' => $this->trust,
            'price_focus' => $this->price_focus,
            'risk_aversion' => $this->risk_aversion,
            'advice_need' => $this->advice_need,
            'sees' => $this->sees,
            'hears' => $this->hears,
            'says_does' => $this->says_does,
            'thinks_feels' => $this->thinks_feels,
            'pains' => $this->pains,
            'gains' => $this->gains,
            'barriers' => $this->barriers,
            'decision_criteria' => $this->decision_criteria,
            'custom_notes' => $this->custom_notes ?: null,
        ]);

        $generator = app(EmpathyMapSummaryGenerator::class);
        $summary = $generator->generate($this->empathyMap->fresh());
        $this->empathyMap->update([
            'generated_summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
        ]);

        $this->redirect(route('empathy-maps.show', $this->empathyMap), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.edit');
    }
}
