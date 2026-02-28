<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\EvaluateBenchmarkRun;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    /** @var array<int> */
    public array $selectedModels = [];

    public string $sortBy = 'quality';

    public ?string $selectedSize = null;

    public string $evaluatorProvider = 'anthropic';

    public string $evaluatorModel = 'claude-sonnet-4-6';

    public ?string $activeEvaluationTab = null;

    public bool $isEvaluating = false;

    public ?string $evaluationStartedAt = null;

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results.evaluations']);
        $this->selectedSize = $this->benchmarkRun->selected_sizes[0] ?? null;
        $this->selectedModels = $this->results->pluck('id')->all();

        $this->activeEvaluationTab = $this->benchmarkRun->results
            ->flatMap->evaluations
            ->map(fn ($e) => "{$e->provider}|{$e->model}")
            ->unique()
            ->first();
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->when($this->selectedSize, fn ($query) => $query->where('example_size', $this->selectedSize))
            ->get();
    }

    /** @return array<string>|null */
    #[Computed]
    public function availableSizes(): ?array
    {
        return $this->benchmarkRun->selected_sizes;
    }

    #[Computed]
    public function selectedResults(): Collection
    {
        $filtered = $this->results->filter(
            fn (BenchmarkResult $r) => in_array($r->id, $this->selectedModels)
        );

        return match ($this->sortBy) {
            'cost' => $filtered->sortBy(fn (BenchmarkResult $r) => $this->currentCosts[$r->id] ?? PHP_FLOAT_MAX)->values(),
            'speed' => $filtered->sortBy('duration_ms')->values(),
            default => $filtered->sortByDesc('quality_score')->values(),
        };
    }

    /**
     * Get stored costs for all completed results.
     *
     * @return array<int, float>
     */
    #[Computed]
    public function currentCosts(): array
    {
        return $this->results
            ->where('status', BenchmarkResultStatus::Completed)
            ->mapWithKeys(fn (BenchmarkResult $r) => [$r->id => (float) $r->total_cost])
            ->all();
    }

    /**
     * @return array{tokens: int|null, cost: float|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->selectedResults->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        $costs = $this->currentCosts;
        $selectedCosts = $completed
            ->map(fn (BenchmarkResult $r) => $costs[$r->id] ?? null)
            ->filter();

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $selectedCosts->isNotEmpty() ? $selectedCosts->min() : null,
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    /** @return array<string, array{label: string, models: array<string, array{label: string}>}> */
    #[Computed]
    public function evaluatorModels(): array
    {
        return app(AiProviderService::class)
            ->getActiveProviders()
            ->mapWithKeys(fn ($setting) => [
                $setting->provider_slug => [
                    'label' => config("ai.providers.{$setting->provider_slug}.label", $setting->provider_slug),
                    'models' => config("ai.providers.{$setting->provider_slug}.models", []),
                ],
            ])
            ->all();
    }

    /** @return array<string, string> Tab key (provider|model) => model label */
    #[Computed]
    public function evaluationTabs(): array
    {
        return $this->benchmarkRun->results
            ->flatMap->evaluations
            ->unique(fn ($e) => "{$e->provider}|{$e->model}")
            ->mapWithKeys(fn ($e) => [
                "{$e->provider}|{$e->model}" => $e->modelLabel(),
            ])
            ->all();
    }

    /** @return array<int, \App\Models\BenchmarkEvaluation> Keyed by benchmark_result_id */
    #[Computed]
    public function activeEvaluations(): array
    {
        if (! $this->activeEvaluationTab) {
            return [];
        }

        [$provider, $model] = explode('|', $this->activeEvaluationTab);

        return $this->benchmarkRun->results
            ->mapWithKeys(function ($result) use ($provider, $model) {
                $eval = $result->evaluations
                    ->first(fn ($e) => $e->provider === $provider && $e->model === $model);

                return $eval ? [$result->id => $eval] : [];
            })
            ->all();
    }

    #[Computed]
    public function totalEvaluationCost(): float
    {
        return (float) $this->benchmarkRun->results
            ->flatMap->evaluations
            ->sum('cost');
    }

    #[Computed]
    public function hasEvaluation(): bool
    {
        return $this->benchmarkRun->results
            ->flatMap->evaluations
            ->isNotEmpty();
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function scenarioKernel(): ?array
    {
        return $this->benchmarkRun->scenario?->empathy_kernel_fixture;
    }

    public function evaluateRun(): void
    {
        if (! $this->benchmarkRun->isFinished()) {
            return;
        }

        $this->isEvaluating = true;
        $this->evaluationStartedAt = now()->toIso8601String();

        EvaluateBenchmarkRun::dispatch(
            $this->benchmarkRun,
            $this->evaluatorProvider,
            $this->evaluatorModel,
        );
    }

    public function copyResultText(int $resultId, bool $allEvaluations = false): void
    {
        $result = BenchmarkResult::with('evaluations')
            ->where('benchmark_run_id', $this->benchmarkRun->id)
            ->find($resultId);

        if (! $result) {
            return;
        }

        $scenario = BenchmarkScenario::with(['industry', 'product', 'targetAudience', 'beliefs'])
            ->findOrFail($this->benchmarkRun->benchmark_scenario_id);

        $evaluations = $allEvaluations
            ? $result->evaluations
            : $result->evaluations->filter(function ($e) {
                if (! $this->activeEvaluationTab) {
                    return false;
                }
                [$provider, $model] = explode('|', $this->activeEvaluationTab);

                return $e->provider === $provider && $e->model === $model;
            });

        $text = $this->buildResultMarkdown($result, $scenario, $evaluations);

        $this->dispatch('copy-to-clipboard', text: $text, resultId: $resultId);
    }

    private function buildResultMarkdown(BenchmarkResult $result, BenchmarkScenario $scenario, Collection $evaluations): string
    {
        $lines = [];
        $lines[] = "# Benchmark-Ergebnis: {$result->modelLabel()}";
        $lines[] = "- **Provider:** {$result->providerLabel()}";
        $lines[] = "- **Model:** {$result->ai_model}";
        $lines[] = '';

        // Scenario section
        $lines[] = '## Szenario';
        $lines[] = "- **Branche:** {$scenario->industry->name}";
        if ($scenario->product) {
            $lines[] = "- **Produkt:** {$scenario->product->name}";
        }
        if ($scenario->targetAudience) {
            $lines[] = "- **Zielgruppe:** {$scenario->targetAudience->name} ({$scenario->targetAudience->role->label()}, {$scenario->targetAudience->age_group->value})";
        }
        $lines[] = "- **Formalität:** {$scenario->formality->label()}";
        $lines[] = "- **Kundenstimmung:** {$scenario->customer_mood->label()}";
        $lines[] = "- **Verkaufston:** {$scenario->sales_tone->label()}";
        $lines[] = "- **Sprechtyp:** {$scenario->speech_type->label()}";
        $lines[] = "- **Fuchs-Intensität:** {$scenario->fuchs_intensity}/5";
        if ($scenario->customer_need) {
            $lines[] = "- **Kundenbedürfnis:** {$scenario->customer_need->label()}";
        }
        $lines[] = "- **Beispielgröße:** {$result->example_size->label()}";
        $lines[] = "- **Beispielanzahl:** {$scenario->example_count}";

        // Beliefs
        if ($scenario->beliefs->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '### Glaubenssätze';
            foreach ($scenario->beliefs as $i => $belief) {
                $layer = $belief->psychological_layer?->label() ?? 'Unbekannt';
                $reframe = $belief->positive_reframe_logic['folk_rule'] ?? null;
                $lines[] = ($i + 1).". [{$layer}] \"{$belief->text}\"";
                if ($reframe) {
                    $lines[] = "   - Reframe: \"{$reframe}\"";
                }
            }
        }

        // Empathy Kernel
        $kernel = $scenario->empathy_kernel_fixture;
        if ($kernel) {
            $lines[] = '';
            $lines[] = '## Empathy Kernel';
            $lines[] = '```json';
            $lines[] = json_encode($kernel, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $lines[] = '```';
        }

        // Generated Wirklichkeiten
        $lines[] = '';
        $lines[] = '## Generierte Wirklichkeiten';
        $blockLabels = ['A' => 'Startsequenz', 'B' => 'Wahrnehmungsbrücke', 'C' => 'Volksglaubenssatz', 'D' => 'Bestätigungstag'];
        $blocks = $result->generated_blocks ?? [];

        for ($w = 0; $w < 3; $w++) {
            $lines[] = '';
            $lines[] = '### Wirklichkeit '.($w + 1);
            foreach (['A', 'B', 'C', 'D'] as $blockIndex => $blockType) {
                $block = $blocks[$w * 4 + $blockIndex] ?? null;
                $content = $block['content'] ?? '—';
                $lines[] = "- **{$blockType} ({$blockLabels[$blockType]}):** \"{$content}\"";
            }
        }

        // Metrics
        $lines[] = '';
        $lines[] = '## Generierungsmetriken';
        $lines[] = "- **Tokens:** {$result->prompt_tokens} (Prompt) + {$result->completion_tokens} (Completion)";
        $lines[] = '- **Kosten:** $'.number_format((float) $result->total_cost, 4);
        $lines[] = "- **Dauer:** {$result->duration_ms}ms";
        $lines[] = "- **Qualitätsscore:** {$result->quality_score}/5";

        if ($result->quality_details) {
            $checkLabels = [
                'has_valid_json' => 'JSON-valide',
                'has_abcd_structure' => 'ABCD-Struktur',
                'formality_consistent' => 'Anrede konsistent',
                'belief_referenced' => 'Belief referenziert',
                'block_count_correct' => 'Block-Anzahl korrekt',
            ];
            $checks = [];
            foreach ($checkLabels as $key => $label) {
                $passed = $result->quality_details[$key] ?? false;
                $checks[] = $label.' '.($passed ? '✓' : '✗');
            }
            $lines[] = '- **Qualitätsdetails:** '.implode(', ', $checks);
        }

        // Evaluations
        foreach ($evaluations as $eval) {
            $lines[] = '';
            $lines[] = "## KI-Bewertung (Evaluator: {$eval->modelLabel()})";
            $lines[] = "- **Gesamtnote:** {$eval->overall}/5";

            $criteriaLabels = [
                'gedankenlesen_effekt' => 'Gedankenlesen-Effekt',
                'belief_stimmigkeit' => 'Belief-Stimmigkeit',
                'natuerlichkeit' => 'Natürlichkeit',
                'zielgruppen_passung' => 'Zielgruppen-Passung',
                'dramaturgie' => 'Dramaturgie',
                'formeltreue' => 'Formeltreue',
                'empathy_alignment' => 'Empathy-Verankerung',
            ];

            foreach ($criteriaLabels as $key => $label) {
                $score = $eval->scores[$key] ?? '—';
                $lines[] = "- **{$label}:** {$score}/5";
            }

            if ($eval->summary) {
                $lines[] = '';
                $lines[] = '### Fazit';
                $lines[] = "\"{$eval->summary}\"";
            }
        }

        return implode("\n", $lines);
    }

    public function startRun(): void
    {
        $pendingResults = $this->benchmarkRun->results()
            ->where('status', BenchmarkResultStatus::Pending)
            ->get();

        if ($pendingResults->isEmpty()) {
            return;
        }

        $this->benchmarkRun->update(['status' => BenchmarkRunStatus::Running]);

        $scenario = BenchmarkScenario::with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->findOrFail($this->benchmarkRun->benchmark_scenario_id);

        $userId = Auth::id();

        foreach ($pendingResults as $result) {
            RunBenchmarkModel::dispatch($result, $scenario, $userId);
        }
    }

    public function updatedEvaluatorProvider(): void
    {
        $models = $this->evaluatorModels[$this->evaluatorProvider]['models'] ?? [];
        $this->evaluatorModel = array_key_first($models) ?? '';
    }

    public function updatedSelectedSize(): void
    {
        unset($this->results, $this->selectedResults, $this->bestValues, $this->currentCosts);
        $this->selectedModels = $this->results->pluck('id')->all();
    }

    public function toggleModel(int $resultId): void
    {
        if (in_array($resultId, $this->selectedModels)) {
            $this->selectedModels = array_values(array_diff($this->selectedModels, [$resultId]));
        } else {
            $this->selectedModels[] = $resultId;
        }

        unset($this->selectedResults, $this->bestValues, $this->currentCosts);
    }

    public function rateResult(int $resultId, float $rating): void
    {
        $result = BenchmarkResult::find($resultId);

        if (! $result || $result->benchmark_run_id !== $this->benchmarkRun->id) {
            return;
        }

        if ($rating < 1 || $rating > 5 || floor($rating) !== $rating) {
            return;
        }

        $result->update(['user_rating' => (int) $rating]);
        unset($this->results, $this->selectedResults, $this->currentCosts);
    }

    public function render(): View
    {
        if ($this->isEvaluating) {
            $hasExpectedEval = $this->benchmarkRun->results
                ->contains(fn ($r) => $r->evaluations
                    ->contains(fn ($e) => $e->provider === $this->evaluatorProvider && $e->model === $this->evaluatorModel)
                );

            if ($hasExpectedEval) {
                $this->isEvaluating = false;
                $this->evaluationStartedAt = null;
                $this->activeEvaluationTab = "{$this->evaluatorProvider}|{$this->evaluatorModel}";
                unset($this->results, $this->selectedResults, $this->bestValues, $this->hasEvaluation, $this->totalEvaluationCost, $this->evaluationTabs, $this->activeEvaluations);
            } elseif ($this->evaluationStartedAt && now()->diffInSeconds($this->evaluationStartedAt) > 120) {
                $this->isEvaluating = false;
                $this->evaluationStartedAt = null;
            }
        }

        return view('livewire.benchmarks.show');
    }
}
