<?php

namespace App\Livewire\EmpathyMaps;

use App\Models\EmpathyMap;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Show extends Component
{
    public EmpathyMap $empathyMap;

    public function mount(EmpathyMap $empathyMap): void
    {
        if ($empathyMap->user_id !== Auth::id()) {
            abort(403);
        }

        $this->empathyMap = $empathyMap;
    }

    #[Computed]
    public function summary(): ?array
    {
        if (! $this->empathyMap->generated_summary) {
            return null;
        }

        return json_decode($this->empathyMap->generated_summary, true);
    }

    public function exportJson(): StreamedResponse
    {
        $data = [
            'created_at' => $this->empathyMap->created_at->toIso8601String(),
            'input' => $this->empathyMap->only([
                'name', 'persona_name', 'age_range', 'product', 'market',
                'buying_stage', 'data_sources', 'trust', 'price_focus',
                'risk_aversion', 'advice_need', 'sees', 'hears', 'says_does',
                'thinks_feels', 'pains', 'gains', 'barriers', 'decision_criteria',
                'custom_notes',
            ]),
            'generated' => $this->summary,
            'ai_analysis' => $this->empathyMap->ai_analysis,
        ];

        $filename = str($this->empathyMap->persona_name)
            ->slug()
            ->append('-empathy-map.json')
            ->toString();

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.show');
    }
}
