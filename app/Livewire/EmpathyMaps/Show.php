<?php

namespace App\Livewire\EmpathyMaps;

use App\Ai\Agents\EmpathyMapAnalysisAgent;
use App\Models\EmpathyMap;
use App\Services\AiProviderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Show extends Component
{
    public EmpathyMap $empathyMap;

    public bool $generating = false;

    public string $tab = 'deterministic';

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
            'ai_analysis_meta' => $this->empathyMap->ai_analysis_meta,
        ];

        $filename = str($this->empathyMap->persona_name)
            ->slug()
            ->append('-empathy-map.json')
            ->toString();

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function generateAiAnalysis(): void
    {
        $this->generating = true;

        try {
            $aiService = app(AiProviderService::class);
            [$provider, $model] = $aiService->getDefault();

            $context = $this->buildAnalysisContext();

            $agent = new EmpathyMapAnalysisAgent($context);
            $response = $agent->prompt(
                'Analysiere die Empathy Map und erstelle operative Handlungsempfehlungen.',
                provider: $provider,
                model: $model,
            );
            $analysis = $response->toArray();

            $meta = [
                'provider' => $response->meta->provider,
                'model' => $response->meta->model,
                'prompt_tokens' => $response->usage->promptTokens,
                'completion_tokens' => $response->usage->completionTokens,
                'cost' => $aiService->calculateCost(
                    $response->meta->provider ?? $provider,
                    $response->meta->model ?? $model,
                    $response->usage->promptTokens,
                    $response->usage->completionTokens,
                ),
                'generated_at' => now()->toIso8601String(),
            ];

            $this->empathyMap->update([
                'ai_analysis' => $analysis,
                'ai_analysis_meta' => $meta,
            ]);
            $this->empathyMap->refresh();
        } finally {
            $this->generating = false;
        }
    }

    private function buildAnalysisContext(): string
    {
        $map = $this->empathyMap;
        $summary = $this->summary;

        $context = "## Empathy Map: {$map->persona_name}\n\n";
        $context .= '**Produkt:** '.($map->product ?? 'k.A.')."\n";
        $context .= '**Markt:** '.($map->market ?? 'k.A.')."\n";
        $context .= '**Kaufphase:** '.($map->buying_stage?->label() ?? 'k.A.')."\n";
        $context .= "**Vertrauen:** {$map->trust}/5\n";
        $context .= "**Preisfokus:** {$map->price_focus}/5\n";
        $context .= "**Risikoscheu:** {$map->risk_aversion}/5\n";
        $context .= "**Beratungsbedarf:** {$map->advice_need}/5\n\n";

        $context .= "### Sieht\n".collect($map->sees)->pluck('text')->map(fn ($t) => "- {$t}")->implode("\n")."\n\n";
        $context .= "### Hoert\n".collect($map->hears)->pluck('text')->map(fn ($t) => "- {$t}")->implode("\n")."\n\n";
        $context .= "### Sagt & Tut\n".collect($map->says_does)->pluck('text')->map(fn ($t) => "- {$t}")->implode("\n")."\n\n";
        $context .= "### Denkt & Fuehlt\n".collect($map->thinks_feels)->pluck('text')->map(fn ($t) => "- {$t}")->implode("\n")."\n\n";
        $context .= "### Probleme (priorisiert)\n".collect($map->pains)->map(fn ($p) => "- [{$p['priority']}] {$p['text']}")->implode("\n")."\n\n";
        $context .= "### Vorteile (priorisiert)\n".collect($map->gains)->map(fn ($g) => "- [{$g['priority']}] {$g['text']}")->implode("\n")."\n\n";

        if ($summary) {
            $context .= "### Deterministische Zusammenfassung\n";
            if (! empty($summary['profile'])) {
                $context .= $summary['profile']."\n\n";
            }
            if (! empty($summary['approach'])) {
                $context .= '**Empfohlene Ansprache:** '.implode('. ', $summary['approach'])."\n\n";
            }
        }

        return $context;
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.show');
    }
}
