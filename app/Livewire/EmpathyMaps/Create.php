<?php

namespace App\Livewire\EmpathyMaps;

use App\Livewire\EmpathyMaps\Concerns\HasWizardSteps;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    use HasWizardSteps;

    public ?int $templateId = null;

    public function mount(): void
    {
        $templateId = request()->query('template');

        if ($templateId) {
            $this->loadTemplate((int) $templateId);
        }
    }

    public function updatedTemplateId(): void
    {
        if ($this->templateId) {
            $this->loadTemplate($this->templateId);
        }
    }

    /** @return Collection<int, EmpathyMap> */
    #[Computed]
    public function availableTemplates(): Collection
    {
        return EmpathyMap::query()
            ->templatesFor(Auth::id())
            ->get();
    }

    public function loadTemplate(int $id): void
    {
        $template = EmpathyMap::query()
            ->where('is_template', true)
            ->where(function ($q) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', Auth::id());
            })
            ->find($id);

        if (! $template) {
            return;
        }

        $this->templateId = $id;
        $this->persona_name = $template->persona_name;
        $this->age_range = $template->age_range ?? '';
        $this->product = $template->product ?? '';
        $this->market = $template->market ?? '';
        $this->buying_stage = $template->buying_stage?->value ?? 'erstinformation';
        $this->data_sources = $template->data_sources ?? '';
        $this->trust = $template->trust;
        $this->price_focus = $template->price_focus;
        $this->risk_aversion = $template->risk_aversion;
        $this->advice_need = $template->advice_need;
        $this->sees = $template->sees ?? [];
        $this->hears = $template->hears ?? [];
        $this->says_does = $template->says_does ?? [];
        $this->thinks_feels = $template->thinks_feels ?? [];
        $this->pains = $template->pains ?? [];
        $this->gains = $template->gains ?? [];
        $this->barriers = $template->barriers ?? [];
        $this->decision_criteria = $template->decision_criteria ?? [];
        $this->custom_notes = $template->custom_notes ?? '';
    }

    public function save(): void
    {
        $this->validateStep();

        $map = Auth::user()->empathyMaps()->create([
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
            'is_template' => false,
        ]);

        $generator = app(EmpathyMapSummaryGenerator::class);
        $summary = $generator->generate($map);
        $map->update([
            'generated_summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
        ]);

        if ($this->save_as_template) {
            $map->replicate()->fill([
                'is_template' => true,
                'name' => $this->name.' (Template)',
                'generated_summary' => null,
                'ai_analysis' => null,
            ])->save();
        }

        $this->redirect(route('empathy-maps.show', $map), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.create');
    }
}
