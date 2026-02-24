# Benchmark Copy Button Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a copy-to-clipboard button per benchmarked model in the KI-Bewertung section that copies scenario context, generated Wirklichkeiten, metrics, and AI evaluations as structured Markdown.

**Architecture:** Livewire action `copyResultText()` builds the Markdown string server-side, dispatches a browser event, and Alpine.js writes it to the clipboard. The KI-Bewertung section is always visible (placeholder when no evaluations exist). Two copy modes: active evaluator tab only (default) or all evaluations for that model.

**Tech Stack:** Livewire 4, Alpine.js, Flux UI Pro, Pest 4

---

### Task 1: Write failing test for `copyResultText` with active evaluator only

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the failing test**

Add at the end of the test file:

```php
it('copies result text for active evaluation tab to clipboard', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'formality' => 'sie',
        'customer_mood' => 'skeptisch',
        'sales_tone' => 'balanced',
        'speech_type' => 'verkaufsleitfaden_pos',
    ]);
    $run = BenchmarkRun::factory()->completed()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1500,
        'completion_tokens' => 800,
        'total_cost' => 0.004200,
        'duration_ms' => 3200,
        'quality_score' => 4.2,
        'quality_details' => [
            'has_valid_json' => true,
            'has_abcd_structure' => true,
            'formality_consistent' => true,
            'belief_referenced' => true,
            'block_count_correct' => false,
        ],
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 1', 'content' => 'W1A content'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 1', 'content' => 'W1B content'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 1', 'content' => 'W1C content'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 1', 'content' => 'W1D content'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 2', 'content' => 'W2A content'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 2', 'content' => 'W2B content'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 2', 'content' => 'W2C content'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 2', 'content' => 'W2D content'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 3', 'content' => 'W3A content'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 3', 'content' => 'W3B content'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 3', 'content' => 'W3C content'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 3', 'content' => 'W3D content'],
        ],
    ]);

    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
        'overall' => 4.5,
        'scores' => [
            'ja_zwang' => 4,
            'belief_stimmigkeit' => 5,
            'natuerlichkeit' => 4,
            'zielgruppen_passung' => 5,
            'dramaturgie' => 4,
            'formeltreue' => 5,
        ],
        'summary' => 'Starke Wirklichkeiten mit guter Struktur.',
        'cost' => 0.003,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('activeEvaluationTab', 'anthropic|claude-sonnet-4-6')
        ->call('copyResultText', $result->id, false)
        ->assertDispatched('copy-to-clipboard', function ($event, $params) use ($scenario) {
            $text = $params['text'];

            // Scenario context
            expect($text)->toContain($scenario->industry->name)
                ->toContain('Sie')
                ->toContain('skeptisch');

            // Generated blocks
            expect($text)->toContain('W1A content')
                ->toContain('W2A content')
                ->toContain('W3A content')
                ->toContain('Wirklichkeit 1')
                ->toContain('Wirklichkeit 2')
                ->toContain('Wirklichkeit 3');

            // Metrics
            expect($text)->toContain('1500')
                ->toContain('800')
                ->toContain('4.2');

            // Evaluation
            expect($text)->toContain('4.5')
                ->toContain('Starke Wirklichkeiten mit guter Struktur.');

            return true;
        });
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="copies result text for active evaluation"`
Expected: FAIL — method `copyResultText` does not exist

---

### Task 2: Implement `copyResultText` method in Show.php

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php:183-197` (add after `evaluateRun()`)

**Step 1: Add the `copyResultText` public method and `buildResultMarkdown` private helper**

Add these two methods after `evaluateRun()` in `Show.php`:

```php
public function copyResultText(int $resultId, bool $allEvaluations = false): void
{
    $result = BenchmarkResult::with('evaluations')
        ->where('benchmark_run_id', $this->benchmarkRun->id)
        ->findOrFail($resultId);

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

    $this->dispatch('copy-to-clipboard', text: $text);
}

private function buildResultMarkdown(BenchmarkResult $result, BenchmarkScenario $scenario, \Illuminate\Support\Collection $evaluations): string
{
    $lines = [];
    $lines[] = "# Benchmark-Ergebnis: {$result->modelLabel()}";
    $lines[] = '';

    // Scenario section
    $lines[] = '## Szenario';
    $lines[] = "- **Branche:** {$scenario->industry->name}";
    if ($scenario->product) {
        $lines[] = "- **Produkt:** {$scenario->product->name}";
    }
    if ($scenario->targetAudience) {
        $lines[] = "- **Zielgruppe:** {$scenario->targetAudience->name}";
    }
    $lines[] = "- **Formalität:** {$scenario->formality->label()}";
    $lines[] = "- **Kundenstimmung:** {$scenario->customer_mood->label()}";
    $lines[] = "- **Verkaufston:** {$scenario->sales_tone->label()}";
    $lines[] = "- **Sprechtyp:** {$scenario->speech_type->label()}";
    $lines[] = "- **Beispielgröße:** {$result->example_size->label()}";
    $lines[] = "- **Beispielanzahl:** {$scenario->example_count}";

    // Beliefs
    if ($scenario->beliefs->isNotEmpty()) {
        $lines[] = '';
        $lines[] = '### Glaubenssätze';
        foreach ($scenario->beliefs as $i => $belief) {
            $layer = $belief->psychological_layer?->label() ?? 'Unbekannt';
            $lines[] = ($i + 1) . ". [{$layer}] \"{$belief->text}\"";
        }
    }

    // Generated Wirklichkeiten
    $lines[] = '';
    $lines[] = '## Generierte Wirklichkeiten';
    $blockLabels = ['A' => 'Startsequenz', 'B' => 'Wahrnehmungsbrücke', 'C' => 'Volksglaubenssatz', 'D' => 'Bestätigungstag'];
    $blocks = $result->generated_blocks ?? [];

    for ($w = 0; $w < 3; $w++) {
        $lines[] = '';
        $lines[] = '### Wirklichkeit ' . ($w + 1);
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
    $lines[] = '- **Kosten:** $' . number_format((float) $result->total_cost, 4);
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
            $checks[] = $label . ' ' . ($passed ? '✓' : '✗');
        }
        $lines[] = '- **Qualitätsdetails:** ' . implode(', ', $checks);
    }

    // Evaluations
    foreach ($evaluations as $eval) {
        $lines[] = '';
        $lines[] = "## KI-Bewertung (Evaluator: {$eval->modelLabel()})";
        $lines[] = "- **Gesamtnote:** {$eval->overall}/5";

        $criteriaLabels = [
            'ja_zwang' => 'Ja-Zwang',
            'belief_stimmigkeit' => 'Belief-Stimmigkeit',
            'natuerlichkeit' => 'Natürlichkeit',
            'zielgruppen_passung' => 'Zielgruppen-Passung',
            'dramaturgie' => 'Dramaturgie',
            'formeltreue' => 'Formeltreue',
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
```

**Step 2: Add necessary import at top of Show.php (if not already present)**

`BenchmarkScenario` is already imported. No new imports needed.

**Step 3: Run the test to verify it passes**

Run: `php.bat artisan test --compact --filter="copies result text for active evaluation"`
Expected: PASS

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: add copyResultText method with Markdown builder"
```

---

### Task 3: Write failing test for `copyResultText` with all evaluations

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the failing test**

```php
it('copies result text with all evaluations when allEvaluations is true', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => array_map(fn ($i) => [
            'block_type' => ['A', 'B', 'C', 'D'][$i % 4],
            'label' => 'Label ' . $i,
            'content' => 'Content ' . $i,
        ], range(0, 11)),
    ]);

    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
        'overall' => 4.0,
        'summary' => 'Anthropic evaluation summary.',
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'google',
        'model' => 'gemini-2.5-pro',
        'overall' => 3.5,
        'summary' => 'Google evaluation summary.',
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('activeEvaluationTab', 'anthropic|claude-sonnet-4-6')
        ->call('copyResultText', $result->id, true)
        ->assertDispatched('copy-to-clipboard', function ($event, $params) {
            $text = $params['text'];

            // Both evaluations present
            expect($text)->toContain('Anthropic evaluation summary.')
                ->toContain('Google evaluation summary.');

            return true;
        });
});
```

**Step 2: Run test to verify it passes (it should pass immediately since logic is already implemented)**

Run: `php.bat artisan test --compact --filter="copies result text with all evaluations"`
Expected: PASS

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add copy all evaluations test"
```

---

### Task 4: Write failing test for `copyResultText` rejecting results from other runs

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the failing test**

```php
it('rejects copyResultText for results from other runs', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $otherRun = BenchmarkRun::factory()->completed()->create();
    $otherResult = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $otherRun->id,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('copyResultText', $otherResult->id, false)
        ->assertNotDispatched('copy-to-clipboard');
});
```

**Step 2: Run test to verify it fails or passes**

Run: `php.bat artisan test --compact --filter="rejects copyResultText for results from other runs"`

The `findOrFail` will throw a 404 since we scope by `benchmark_run_id`. Livewire wraps this as an exception. We need the test to expect this. Update the test if needed to use `->assertStatus(404)` or adjust the method to silently return.

**If it fails:** Adjust the `copyResultText` method to use `find()` instead of `findOrFail()` and return early:

```php
$result = BenchmarkResult::with('evaluations')
    ->where('benchmark_run_id', $this->benchmarkRun->id)
    ->find($resultId);

if (! $result) {
    return;
}
```

**Step 3: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="rejects copyResultText for results from other runs"`
Expected: PASS

**Step 4: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add security test for copyResultText cross-run rejection"
```

---

### Task 5: Update Blade template — always show KI-Bewertung section with placeholder

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php:337-439`

**Step 1: Remove the `@if($this->hasEvaluation)` guard around KI-Bewertung section**

The KI-Bewertung section (lines 338-439) is currently wrapped in `@if($this->hasEvaluation)`. Replace with always-visible section. When no evaluations exist, show a placeholder row instead of the evaluation tabs/scores.

Replace the entire section from line 337 (`{{-- KI-Bewertung sub-header (collapsible) --}}`) through line 439 (`@endif`) with:

```blade
{{-- KI-Bewertung sub-header (collapsible) --}}
<tr class="cursor-pointer select-none border-t border-zinc-200 dark:border-zinc-700" @click="kiBewertung = !kiBewertung">
    <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                    {{ __('KI-Bewertung') }}
                </span>
                @foreach($this->evaluationTabs as $tabKey => $tabLabel)
                    <button
                        type="button"
                        wire:click.stop="$set('activeEvaluationTab', '{{ $tabKey }}')"
                        @class([
                            'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium transition-colors',
                            'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300' => $activeEvaluationTab === $tabKey,
                            'bg-zinc-100 text-zinc-500 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-600' => $activeEvaluationTab !== $tabKey,
                        ])
                    >{{ $tabLabel }}</button>
                @endforeach
            </div>
            <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="kiBewertung ? 'rotate-180' : ''" />
        </div>
    </td>
</tr>

@if($this->hasEvaluation)
    {{-- Overall score row --}}
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        ... (keep existing overall/criteria/summary rows unchanged)
    </tr>

    {{-- Copy button row --}}
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ __('Kopieren') }}
        </td>
        @foreach($this->selectedResults as $result)
            @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
            <td wire:key="copy-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                @if($eval)
                    <div
                        x-data="{ copied: false, mode: 'active' }"
                        x-on:copy-to-clipboard.window="navigator.clipboard.writeText($event.detail.text).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                        class="flex items-center justify-center gap-1"
                    >
                        <flux:button
                            size="xs"
                            variant="subtle"
                            wire:click="copyResultText({{ $result->id }}, false)"
                            x-show="!copied"
                            icon="clipboard-document"
                        />
                        <flux:button
                            size="xs"
                            variant="subtle"
                            wire:click="copyResultText({{ $result->id }}, true)"
                            x-show="!copied"
                            icon="clipboard-document-list"
                            x-bind:title="'Alle Bewertungen kopieren'"
                        />
                        <flux:icon.check x-show="copied" x-cloak class="size-4 text-green-500" />
                    </div>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>
@else
    {{-- Placeholder row when no evaluations exist --}}
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-800"></td>
        @foreach($this->selectedResults as $result)
            <td wire:key="eval-placeholder-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Noch keine KI-Bewertung') }}</span>
            </td>
        @endforeach
    </tr>
@endif
```

**Key changes:**
1. The collapsible sub-header with tabs is always rendered (no `@if($this->hasEvaluation)` guard on it)
2. The evaluation detail rows (overall, criteria, summary) are still guarded by `@if($this->hasEvaluation)`
3. A new "Copy" row is added after the summary row, with two buttons per model column
4. When no evaluations exist, a placeholder row says "Noch keine KI-Bewertung"

**Step 2: Fix the Alpine `copy-to-clipboard` listener scoping**

The `x-on:copy-to-clipboard.window` listener triggers on ALL columns simultaneously. We need to scope it per result. Change the approach: use the Livewire event with the result ID and check it in Alpine.

Update the `copyResultText` method dispatch to include the result ID:

```php
$this->dispatch('copy-to-clipboard', text: $text, resultId: $resultId);
```

And update the Alpine x-data in the copy button cell:

```blade
<div
    x-data="{ copied: false }"
    x-on:copy-to-clipboard.window="if ($event.detail.resultId === {{ $result->id }}) { navigator.clipboard.writeText($event.detail.text).then(() => { copied = true; setTimeout(() => copied = false, 2000) }) }"
    class="flex items-center justify-center gap-1"
>
```

**Step 3: Run all existing tests to ensure nothing breaks**

Run: `php.bat artisan test --compact --filter="Benchmarks"`
Expected: All tests pass

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php app/Livewire/Benchmarks/Show.php
git commit -m "feat: add copy button to KI-Bewertung section with always-visible placeholder"
```

---

### Task 6: Write test for Blade rendering of copy button and placeholder

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the tests**

```php
it('shows KI-Bewertung placeholder when no evaluations exist', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('KI-Bewertung')
        ->assertSee('Noch keine KI-Bewertung');
});

it('shows copy buttons when evaluations exist', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('KI-Bewertung')
        ->assertDontSee('Noch keine KI-Bewertung')
        ->assertSeeHtml('wire:click="copyResultText(' . $result->id . ', false)"');
});
```

**Step 2: Run the tests**

Run: `php.bat artisan test --compact --filter="shows KI-Bewertung placeholder"`
Run: `php.bat artisan test --compact --filter="shows copy buttons when evaluations"`
Expected: PASS

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add Blade rendering tests for copy button and placeholder"
```

---

### Task 7: Run full test suite and finalize

**Step 1: Run all ShowTest tests**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\ShowTest"`
Expected: All tests pass

**Step 2: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 3: Final commit if any formatting changes**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
