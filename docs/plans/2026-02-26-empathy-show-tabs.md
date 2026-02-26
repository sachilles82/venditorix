# Empathy Map Show Tabs + AI Metadata — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Split the empathy map Show page into two tabs (deterministic vs AI analysis) and capture/display AI metadata (model, tokens, cost).

**Architecture:** New `ai_analysis_meta` JSON column stores metadata separately from analysis results. Flux UI tabs (existing pattern with `wire:model` + `x-show`) separate the two output types. Token/cost data is extracted from the Prism `$response->usage` and `$response->meta` objects.

**Tech Stack:** Livewire 4, Flux UI Pro tabs, Laravel migrations, Pest 4

---

### Task 1: Migration — add `ai_analysis_meta` column

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_ai_analysis_meta_to_empathy_maps_table.php`

**Step 1: Create migration**

Run:
```bash
php.bat artisan make:migration add_ai_analysis_meta_to_empathy_maps_table --table=empathy_maps --no-interaction
```

**Step 2: Write migration content**

```php
public function up(): void
{
    Schema::table('empathy_maps', function (Blueprint $table) {
        $table->json('ai_analysis_meta')->nullable()->after('ai_analysis');
    });
}

public function down(): void
{
    Schema::table('empathy_maps', function (Blueprint $table) {
        $table->dropColumn('ai_analysis_meta');
    });
}
```

**Step 3: Run migration**

Run: `php.bat artisan migrate --no-interaction`

**Step 4: Commit**

```bash
git add database/migrations/*add_ai_analysis_meta*
git commit -m "feat(empathy): add ai_analysis_meta column"
```

---

### Task 2: Model — add `ai_analysis_meta` to fillable + casts

**Files:**
- Modify: `app/Models/EmpathyMap.php`

**Step 1: Add to `$fillable` array**

Add `'ai_analysis_meta'` after `'ai_analysis'` in the `$fillable` array.

**Step 2: Add to `casts()` method**

Add `'ai_analysis_meta' => 'array'` in the `casts()` return array, after the `'ai_analysis'` cast.

**Step 3: Run existing tests to verify no regression**

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`

**Step 4: Commit**

```bash
git add app/Models/EmpathyMap.php
git commit -m "feat(empathy): add ai_analysis_meta to model fillable and casts"
```

---

### Task 3: Test — AI metadata is captured and stored

**Files:**
- Modify: `tests/Feature/EmpathyMaps/ShowTest.php`

**Step 1: Write the failing test**

Add a new test after the existing "generates AI analysis" test:

```php
it('stores AI analysis metadata with provider model and token info', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    EmpathyMapAnalysisAgent::fake([
        [
            'marketing' => ['Test-Empfehlung'],
            'vertrieb' => ['Test-Empfehlung'],
            'produkt' => ['Test-Empfehlung'],
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->call('generateAiAnalysis');

    $map->refresh();
    expect($map->ai_analysis_meta)->toBeArray()
        ->and($map->ai_analysis_meta)->toHaveKeys([
            'provider', 'model', 'prompt_tokens', 'completion_tokens', 'cost', 'generated_at',
        ])
        ->and($map->ai_analysis_meta['prompt_tokens'])->toBeInt()
        ->and($map->ai_analysis_meta['completion_tokens'])->toBeInt()
        ->and($map->ai_analysis_meta['cost'])->toBeNumeric()
        ->and($map->ai_analysis_meta['generated_at'])->toBeString();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="stores AI analysis metadata"`
Expected: FAIL (ai_analysis_meta is null)

**Step 3: Commit failing test**

```bash
git add tests/Feature/EmpathyMaps/ShowTest.php
git commit -m "test(empathy): add failing test for AI analysis metadata storage"
```

---

### Task 4: Backend — capture metadata in `generateAiAnalysis()`

**Files:**
- Modify: `app/Livewire/EmpathyMaps/Show.php`

**Step 1: Update `generateAiAnalysis()` to capture metadata**

Replace the current implementation (lines 64-87) with:

```php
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
```

**Step 2: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="stores AI analysis metadata"`
Expected: PASS

**Step 3: Run all empathy map tests**

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`
Expected: All PASS

**Step 4: Commit**

```bash
git add app/Livewire/EmpathyMaps/Show.php
git commit -m "feat(empathy): capture AI analysis metadata (provider, tokens, cost)"
```

---

### Task 5: Backend — add `$tab` property and update `exportJson()`

**Files:**
- Modify: `app/Livewire/EmpathyMaps/Show.php`

**Step 1: Add `$tab` property**

Add after the `$generating` property:

```php
public string $tab = 'deterministic';
```

**Step 2: Update `exportJson()` to include metadata**

In the `exportJson()` method, add `ai_analysis_meta` to the exported data array:

```php
'ai_analysis_meta' => $this->empathyMap->ai_analysis_meta,
```

Add it after the `'ai_analysis'` line.

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`

**Step 4: Commit**

```bash
git add app/Livewire/EmpathyMaps/Show.php
git commit -m "feat(empathy): add tab property and include meta in JSON export"
```

---

### Task 6: Frontend — add tabs and restructure content

**Files:**
- Modify: `resources/views/livewire/empathy-maps/show.blade.php`

**Step 1: Replace the "Generierte Analyse" and "AI-Analyse" sections with tabbed layout**

Find the `{{-- Generated Summary --}}` section (line 243) through the end of the `{{-- AI Analysis Section --}}` (line 367). Replace both sections with:

```blade
{{-- Analysis Tabs --}}
<div class="mb-8">
    <flux:tabs wire:model="tab">
        <flux:tab name="deterministic">{{ __('Deterministische Analyse') }}</flux:tab>
        <flux:tab name="ai">{{ __('KI-Analyse') }}</flux:tab>
    </flux:tabs>

    {{-- Tab: Deterministic Analysis --}}
    <div x-show="$wire.tab === 'deterministic'" class="mt-6 space-y-6">
        @if($this->summary)
            {{-- Profile text --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading size="base" class="mb-2">{{ __('Kundenprofil') }}</flux:heading>
                <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $this->summary['profile'] ?? '' }}</p>
            </div>

            {{-- Key Insights --}}
            @if(! empty($this->summary['insights']))
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <flux:heading size="base" class="mb-3">{{ __('Schlüssel-Erkenntnisse') }}</flux:heading>
                    <div class="space-y-2">
                        @foreach($this->summary['insights'] as $insight)
                            <div class="flex items-start gap-2 text-sm">
                                <flux:icon.light-bulb class="mt-0.5 size-4 shrink-0 text-amber-500" />
                                <span>{{ $insight }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Approach recommendations --}}
            @if(! empty($this->summary['approach']))
                <div class="rounded-xl border border-green-200 bg-green-50/30 p-5 dark:border-green-900/30 dark:bg-green-950/10">
                    <flux:heading size="base" class="mb-3">{{ __('Empfohlene Ansprache') }}</flux:heading>
                    <ul class="space-y-2">
                        @foreach($this->summary['approach'] as $item)
                            <li class="flex items-start gap-2 text-sm">
                                <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-green-600 dark:text-green-400" />
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Donts --}}
            @if(! empty($this->summary['donts']))
                <div class="rounded-xl border border-red-200 bg-red-50/30 p-5 dark:border-red-900/30 dark:bg-red-950/10">
                    <flux:heading size="base" class="mb-3">{{ __('Vermeiden') }}</flux:heading>
                    <ul class="space-y-2">
                        @foreach($this->summary['donts'] as $item)
                            <li class="flex items-start gap-2 text-sm">
                                <flux:icon.x-circle class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400" />
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @else
            <div class="rounded-xl border-2 border-dashed border-zinc-300 p-6 text-center dark:border-zinc-600">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Keine deterministische Analyse vorhanden. Erstellen Sie die Empathy Map neu, um eine Analyse zu generieren.') }}
                </p>
            </div>
        @endif
    </div>

    {{-- Tab: AI Analysis --}}
    <div x-show="$wire.tab === 'ai'" class="mt-6">
        @if($empathyMap->ai_analysis)
            {{-- Metadata line --}}
            @if($empathyMap->ai_analysis_meta)
                <p class="mb-4 text-xs text-zinc-400">
                    {{ $empathyMap->ai_analysis_meta['provider'] ?? '' }}/{{ $empathyMap->ai_analysis_meta['model'] ?? '' }}
                    &middot;
                    {{ number_format($empathyMap->ai_analysis_meta['prompt_tokens'] ?? 0, 0, ',', '.') }} + {{ number_format($empathyMap->ai_analysis_meta['completion_tokens'] ?? 0, 0, ',', '.') }} Tokens
                    &middot;
                    {{ number_format($empathyMap->ai_analysis_meta['cost'] ?? 0, 4, ',', '.') }} &euro;
                    &middot;
                    {{ isset($empathyMap->ai_analysis_meta['generated_at']) ? \Carbon\Carbon::parse($empathyMap->ai_analysis_meta['generated_at'])->format('d.m.Y H:i') : '' }}
                </p>
            @endif

            <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                {{-- Marketing --}}
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-900/20">
                    <h4 class="mb-3 font-semibold text-blue-700 dark:text-blue-300">{{ __('Marketing') }}</h4>
                    <ul class="space-y-2">
                        @foreach($empathyMap->ai_analysis['marketing'] ?? [] as $item)
                            <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>

                {{-- Vertrieb --}}
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
                    <h4 class="mb-3 font-semibold text-green-700 dark:text-green-300">{{ __('Vertrieb') }}</h4>
                    <ul class="space-y-2">
                        @foreach($empathyMap->ai_analysis['vertrieb'] ?? [] as $item)
                            <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>

                {{-- Produkt --}}
                <div class="rounded-lg border border-purple-200 bg-purple-50 p-4 dark:border-purple-800 dark:bg-purple-900/20">
                    <h4 class="mb-3 font-semibold text-purple-700 dark:text-purple-300">{{ __('Produkt') }}</h4>
                    <ul class="space-y-2">
                        @foreach($empathyMap->ai_analysis['produkt'] ?? [] as $item)
                            <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <flux:button
                wire:click="generateAiAnalysis"
                wire:loading.attr="disabled"
                wire:target="generateAiAnalysis"
                variant="ghost"
                size="sm"
            >
                <span wire:loading.remove wire:target="generateAiAnalysis">{{ __('Erneut generieren') }}</span>
                <span wire:loading wire:target="generateAiAnalysis">{{ __('Generiere...') }}</span>
            </flux:button>
        @else
            <div class="rounded-xl border-2 border-dashed border-zinc-300 p-6 text-center dark:border-zinc-600">
                <flux:icon.sparkles class="mx-auto mb-3 size-8 text-zinc-400" />
                <p class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Lassen Sie die Empathy Map von der KI analysieren, um operative Handlungsempfehlungen fuer Marketing, Vertrieb und Produkt zu erhalten.') }}
                </p>
                <flux:button
                    wire:click="generateAiAnalysis"
                    wire:loading.attr="disabled"
                    wire:target="generateAiAnalysis"
                    variant="primary"
                >
                    <span wire:loading.remove wire:target="generateAiAnalysis">{{ __('AI-Analyse generieren') }}</span>
                    <span wire:loading wire:target="generateAiAnalysis">{{ __('Generiere...') }}</span>
                </flux:button>
            </div>
        @endif
    </div>
</div>
```

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add resources/views/livewire/empathy-maps/show.blade.php
git commit -m "feat(empathy): add tabs separating deterministic and AI analysis"
```

---

### Task 7: Tests — update existing tests for tab visibility

**Files:**
- Modify: `tests/Feature/EmpathyMaps/ShowTest.php`

**Step 1: Verify existing tests still pass**

The `x-show` approach means both tab contents are in the DOM (just hidden via CSS). Tests using `assertSee` should still find text in both tabs. Run:

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`

If all pass, no changes needed — `assertSee` checks the full HTML regardless of `x-show` visibility.

**Step 2: Add test for metadata display in view**

```php
it('displays AI analysis metadata in the view', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'ai_analysis' => [
            'marketing' => ['Test'],
            'vertrieb' => ['Test'],
            'produkt' => ['Test'],
        ],
        'ai_analysis_meta' => [
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'prompt_tokens' => 1200,
            'completion_tokens' => 450,
            'cost' => 0.0034,
            'generated_at' => '2026-02-26T14:30:00+00:00',
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->assertSee('deepseek/deepseek-chat')
        ->assertSee('1.200')
        ->assertSee('450')
        ->assertSee('26.02.2026 14:30');
});
```

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="EmpathyMaps"`
Expected: All PASS

**Step 4: Run Pint on test file**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/EmpathyMaps/ShowTest.php
git commit -m "test(empathy): add metadata display test and verify tab compatibility"
```
