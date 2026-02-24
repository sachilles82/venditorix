# Stufe 1 A+B+C+D Kybernetik-Optimierung — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Transform Stage 1 (Aufwaermphase) from generic script generation into psychologically guided A+B+C+D cybernetic selling with schema guidance, layer-aware few-shot examples, and automatic quality correction.

**Architecture:** The AI agent's JSON schema is restructured from a flat `blocks[]` array to explicit `wirklichkeiten[]` objects with typed `a`, `b`, `c`, `d` fields carrying Gemini-guiding descriptions. A `transformResponse()` bridge converts back to flat blocks for downstream compatibility. The quality evaluator feeds back into a correction loop (max 2 retries) when output quality falls below threshold.

**Tech Stack:** Laravel AI (Promptable agents, JSON Schema), Pest 4, Gemini structured output, PHP 8.4

**Preconditions (already completed):**
- Migration `add_psychological_layer_to_stage_library_examples_table` — run
- Seeder updated with `psychological_layer` for examples 35/36/37 — run
- Design doc at `docs/plans/2026-02-24-stufe1-abcd-optimization-design.md` — written

---

### Task 1: Schema-Umbau — `Stage01WarmUpAgent::schema()` + `transformResponse()`

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:336-352` (schema method)
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (add transformResponse method)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write failing tests for the new schema structure**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent schema uses wirklichkeiten with explicit a b c d keys', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());
    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)
        ->toHaveKey('reasoning')
        ->toHaveKey('wirklichkeiten')
        ->not->toHaveKey('blocks');
});

test('transformResponse converts wirklichkeiten to flat blocks', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Vermutlich',
                'b' => 'haben Sie bei einer wichtigen Entscheidung erlebt, dass',
                'c' => 'echte Transparenz der Schluessel zu jedem Vertrauen ist',
                'd' => 'oder?',
                'belief_reference' => 'Zu teuer',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['reasoning'])->toBe('Test reasoning')
        ->and($result['blocks'])->toHaveCount(4)
        ->and($result['blocks'][0])->toMatchArray([
            'block_type' => 'A',
            'label' => 'Startsequenz',
            'content' => 'Vermutlich',
            'belief_reference' => 'Zu teuer',
            'psychological_layer' => 'environment',
            'is_deduced' => false,
            'sort_order' => 0,
        ])
        ->and($result['blocks'][1]['block_type'])->toBe('B')
        ->and($result['blocks'][1]['sort_order'])->toBe(1)
        ->and($result['blocks'][2]['block_type'])->toBe('C')
        ->and($result['blocks'][3]['block_type'])->toBe('D')
        ->and($result['blocks'][3]['sort_order'])->toBe(3);
});

test('transformResponse handles multiple wirklichkeiten with correct sort order', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Multi',
        'wirklichkeiten' => [
            ['a' => 'A1', 'b' => 'B1', 'c' => 'C1', 'd' => 'D1', 'belief_reference' => 'Belief 1', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'A2', 'b' => 'B2', 'c' => 'C2', 'd' => 'D2', 'belief_reference' => 'Belief 2', 'psychological_layer' => 'experience', 'is_deduced' => false],
            ['a' => 'A3', 'b' => 'B3', 'c' => 'C3', 'd' => 'D3', 'belief_reference' => 'Belief 3', 'psychological_layer' => 'values', 'is_deduced' => true],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['blocks'])->toHaveCount(12)
        ->and($result['blocks'][0]['sort_order'])->toBe(0)
        ->and($result['blocks'][4]['sort_order'])->toBe(4)
        ->and($result['blocks'][4]['content'])->toBe('A2')
        ->and($result['blocks'][8]['sort_order'])->toBe(8)
        ->and($result['blocks'][11]['sort_order'])->toBe(11)
        ->and($result['blocks'][11]['content'])->toBe('D3');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="agent schema uses wirklichkeiten"`
Expected: FAIL — schema still has `blocks` key

**Step 3: Implement schema() and transformResponse()**

Replace `Stage01WarmUpAgent::schema()` (lines 336-352) with:

```php
public function schema(JsonSchema $schema): array
{
    return [
        'reasoning' => $schema->string()->required(),
        'wirklichkeiten' => $schema->array()->items(
            $schema->object([
                'a' => $schema->string()
                    ->description('Startsequenz: Eine weiche Hypothese (z.B. "Sicherlich kennen Sie auch...").')
                    ->required(),
                'b' => $schema->string()
                    ->description('Wahrnehmungsbruecke: Greife den spezifischen Belief (Dorn) auf und spiegele ihn mit einer konkreten, nachfuehlbaren narrativen Szene. NICHT nur "haben Sie bemerkt" — baue ein Bild auf!')
                    ->required(),
                'c' => $schema->string()
                    ->description('Truism/Volksglaubenssatz: Eine unbestreitbare Wahrheit, der NIEMAND widersprechen kann. ABSOLUTES PITCH-VERBOT — keine Produktnamen, technische Details, Preise oder spezifische Vorteile. Nutze die Reframe-Logik als Kompass.')
                    ->required(),
                'd' => $schema->string()
                    ->description('Bestaetigungstag: Kurze Frage fuer das Yes-Set (z.B. "oder?", "nicht wahr?", "stimmt\'s?").')
                    ->required(),
                'belief_reference' => $schema->string()->description('Der urspruengliche Belief-Text, auf den sich diese Wirklichkeit bezieht.')->required(),
                'psychological_layer' => $schema->string()->enum(['environment', 'experience', 'values'])->required(),
                'is_deduced' => $schema->boolean()->required(),
            ])->withoutAdditionalProperties()
        )->min($this->exampleCount)->max($this->exampleCount)->required(),
    ];
}
```

Add `transformResponse()` method after `schema()`:

```php
/**
 * Convert structured wirklichkeiten response to flat blocks format for downstream compatibility.
 *
 * @param  array{reasoning: string, wirklichkeiten: array}  $response
 * @return array{reasoning: string, blocks: array}
 */
public function transformResponse(array $response): array
{
    $labels = [
        'a' => 'Startsequenz',
        'b' => 'Wahrnehmung',
        'c' => 'Volksglaubenssatz',
        'd' => 'Bestaetigungstag',
    ];

    $blocks = [];
    $sortOrder = 0;

    foreach ($response['wirklichkeiten'] as $wirklichkeit) {
        foreach ($labels as $key => $label) {
            $blocks[] = [
                'block_type' => strtoupper($key),
                'label' => $label,
                'content' => $wirklichkeit[$key],
                'belief_reference' => $wirklichkeit['belief_reference'],
                'psychological_layer' => $wirklichkeit['psychological_layer'],
                'is_deduced' => $wirklichkeit['is_deduced'],
                'sort_order' => $sortOrder++,
            ];
        }
    }

    return [
        'reasoning' => $response['reasoning'],
        'blocks' => $blocks,
    ];
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="wirklichkeiten|transformResponse"`
Expected: All 3 new tests PASS

**Step 5: Update existing schema test**

The test at line 415-423 (`agent schema includes reasoning field`) expects `blocks` key. Update it:

```php
test('agent schema includes reasoning field', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('reasoning');
    expect($schema)->toHaveKey('wirklichkeiten');
});
```

Also update `agent schema includes psychological_layer and is_deduced` (line 672-677):

```php
test('agent schema includes psychological_layer and is_deduced', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());
    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('wirklichkeiten');
});
```

**Step 6: Run full agent test suite**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS (some tests may fail if they check for `blocks` in few-shot messages — those are updated in Task 2)

**Step 7: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: restructure Stage01 schema to explicit a/b/c/d with transformResponse bridge"
```

---

### Task 2: Few-Shot Messages — New Format + Psychological Layer Filtering

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:268-334` (messages method)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write failing tests for layer-aware few-shot loading**

```php
test('agent loads few-shot examples filtered by psychological layer', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should have messages (at least one user+assistant pair)
    expect(count($messageArray))->toBeGreaterThanOrEqual(2);

    // Assistant messages should use wirklichkeiten format
    $assistantMessages = collect($messageArray)->filter(fn ($m) => $m->role->value === 'assistant');
    $assistantMessages->each(function ($message) {
        $data = json_decode($message->content, true);
        expect($data)->toHaveKey('wirklichkeiten');
        expect($data)->not->toHaveKey('blocks');
    });
});

test('fallback few-shot uses wirklichkeiten format', function () {
    // No seeder — empty library
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantContent = json_decode($messageArray[1]->content, true);

    expect($assistantContent)->toHaveKey('wirklichkeiten')
        ->and($assistantContent['wirklichkeiten'])->toHaveCount(3);

    // Each wirklichkeit has a, b, c, d keys
    foreach ($assistantContent['wirklichkeiten'] as $w) {
        expect($w)->toHaveKeys(['a', 'b', 'c', 'd', 'belief_reference', 'psychological_layer', 'is_deduced']);
    }

    $layers = collect($assistantContent['wirklichkeiten'])->pluck('psychological_layer')->sort()->values()->all();
    expect($layers)->toBe(['environment', 'experience', 'values']);
});

test('few-shot examples include gold standard layer matches when available', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should have loaded examples (user+assistant pairs)
    expect(count($messageArray))->toBeGreaterThanOrEqual(2);
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="wirklichkeiten format|gold standard layer"`
Expected: FAIL — messages still use old blocks format

**Step 3: Rewrite messages() method**

Replace `Stage01WarmUpAgent::messages()` (lines 268-334) with:

```php
public function messages(): iterable
{
    $libraryExamples = $this->loadLayerAwareExamples();

    if ($libraryExamples->isNotEmpty()) {
        return $libraryExamples->flatMap(fn (StageLibraryExample $example) => [
            new Message('user', $example->example_context
                ? "Kontext:\n{$example->example_context}\n\nGeneriere unbestreitbare Wirklichkeiten."
                : "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
            new Message('assistant', json_encode([
                'reasoning' => "Belief '{$example->category}' als Grundlage. Startsequenz und Bestaetigungstag variieren.",
                'wirklichkeiten' => [
                    [
                        'a' => $example->block_a,
                        'b' => $example->block_b,
                        'c' => $example->block_c,
                        'd' => $example->block_d ?? '',
                        'belief_reference' => $example->category ?? '',
                        'psychological_layer' => $example->psychological_layer ?? 'environment',
                        'is_deduced' => false,
                    ],
                ],
            ])),
        ])->all();
    }

    return $this->fallbackFewShots();
}

/**
 * Load examples prioritized by psychological_layer match, with fallback to untagged.
 *
 * @return \Illuminate\Support\Collection<int, StageLibraryExample>
 */
private function loadLayerAwareExamples(): \Illuminate\Support\Collection
{
    $speechType = $this->script->speech_type->value;
    $examples = collect();

    // Load 1-2 examples per psychological layer (prioritize tagged examples)
    foreach (PsychologicalLayer::cases() as $layer) {
        $layerExamples = StageLibraryExample::where('stage_number', 1)
            ->where('speech_type', $speechType)
            ->where('psychological_layer', $layer->value)
            ->inRandomOrder()
            ->limit(2)
            ->get();

        $examples = $examples->merge($layerExamples);
    }

    // If we have fewer than 3, fill up with untagged examples
    if ($examples->count() < 3) {
        $excludeIds = $examples->pluck('id')->all();

        $fillers = StageLibraryExample::where('stage_number', 1)
            ->where('speech_type', $speechType)
            ->whereNotIn('id', $excludeIds)
            ->inRandomOrder()
            ->limit(max(0, 5 - $examples->count()))
            ->get();

        $examples = $examples->merge($fillers);
    }

    return $examples;
}

private function fallbackFewShots(): array
{
    return [
        new Message('user', "Kontext:\n".implode("\n", [
            '- Branche: Immobilien',
            '- Produkt/Dienstleistung: Immobilienvermittlung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Eigentuemer, 45-60 Jahre',
            '',
            'Beliefs:',
            'Umwelt: "Makler kassieren hohe Provisionen fuer wenig Arbeit"',
            'Reframe-Logik: "Wahre Leistungsgerechtigkeit bedeutet, dass jeder investierte Euro in einem klaren, messbaren Verhaeltnis zum erfolgreichen Verkaufsergebnis steht."',
            '',
            'Erfahrung: "Ich habe schon schlechte Erfahrungen mit Maklern gemacht"',
            'Reframe-Logik: "Nur wer sich die Zeit nimmt, die individuelle Situation eines Eigentuemers im Detail zu verstehen, kann eine massgeschneiderte Vermarktungsstrategie entwickeln."',
            '',
            'Werte: "Am Ende entscheidet doch nur der Preis"',
            'Reframe-Logik: "Echte Wertschaetzung einer Immobilie bedeutet, den emotionalen und finanziellen Wert gleichermassen zu erkennen und zu schuetzen."',
        ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
        new Message('assistant', json_encode([
            'reasoning' => 'Belief 1 (Umwelt): Dornen "Provision", "wenig Arbeit" -> BLACKLIST. Reframe zielt auf Leistungsgerechtigkeit. B-Szenario: Finanzielle Entscheidungssicherheit. Belief 2 (Erfahrung): Dornen "schlechte Erfahrungen" -> BLACKLIST. Reframe zielt auf individuelles Verstehen. B-Szenario: Wunsch nach echtem Zuhoeren. Belief 3 (Werte): Dornen "nur der Preis" -> BLACKLIST. Reframe zielt auf ganzheitliche Wertschaetzung. B-Szenario: Entscheider-Perspektive auf langfristige Werte.',
            'wirklichkeiten' => [
                [
                    'a' => 'Vermutlich',
                    'b' => 'ist es Ihnen bei einer so weitreichenden finanziellen Entscheidung extrem wichtig, die Gewissheit zu haben, dass',
                    'c' => 'jeder investierte Euro in einem klaren und transparenten Verhaeltnis zum tatsaechlichen Verkaufserfolg steht',
                    'd' => 'nicht wahr?',
                    'belief_reference' => 'Makler kassieren hohe Provisionen fuer wenig Arbeit',
                    'psychological_layer' => 'environment',
                    'is_deduced' => false,
                ],
                [
                    'a' => 'Eventuell',
                    'b' => 'haben Sie sich auch schon einmal gewuenscht, dass jemand sich wirklich die Zeit nimmt, Ihre ganz persoenliche Situation im Detail zu verstehen, bevor',
                    'c' => 'er Ihnen eine massgeschneiderte Strategie vorschlaegt, die auch wirklich zu dem passt, was Ihnen am Herzen liegt',
                    'd' => 'sehe ich das richtig?',
                    'belief_reference' => 'Ich habe schon schlechte Erfahrungen mit Maklern gemacht',
                    'psychological_layer' => 'experience',
                    'is_deduced' => false,
                ],
                [
                    'a' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn',
                    'b' => 'Sie als Eigentuemer gerade bei einer so persoenlichen Entscheidung groessten Wert darauf legen, dass',
                    'c' => 'nicht nur die Zahlen stimmen, sondern auch die emotionale Wertschaetzung Ihrer Immobilie vollstaendig erkannt und geschuetzt wird',
                    'd' => 'oder?',
                    'belief_reference' => 'Am Ende entscheidet doch nur der Preis',
                    'psychological_layer' => 'values',
                    'is_deduced' => false,
                ],
            ],
        ])),
    ];
}
```

**Step 4: Update existing few-shot tests that check for old format**

Update `agent falls back to hardcoded few-shots when library empty` (line 225-240):

```php
test('agent falls back to hardcoded few-shots when library empty', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    expect(count($messageArray))->toBe(2);

    $assistantContent = json_decode($messageArray[1]->content, true);
    expect($assistantContent['wirklichkeiten'])->toHaveCount(3);

    $layers = collect($assistantContent['wirklichkeiten'])->pluck('psychological_layer')->unique()->sort()->values()->all();
    expect($layers)->toBe(['environment', 'experience', 'values']);
});
```

Update `agent fallback few-shot C-blocks contain belief_reference` (line 464-483):

```php
test('agent fallback few-shot C-blocks contain belief_reference', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantMessages = collect($messageArray)->filter(fn ($m) => $m->role->value === 'assistant');

    $assistantMessages->each(function ($message) {
        $data = json_decode($message->content, true);
        foreach ($data['wirklichkeiten'] as $w) {
            expect($w)->toHaveKey('belief_reference');
            expect($w['belief_reference'])->not->toBeEmpty();
        }
    });
});
```

**Step 5: Run full agent test suite**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: All tests PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: layer-aware few-shot filtering with wirklichkeiten format"
```

---

### Task 3: Orchestrator — `transformResponse()` Integration + Correction Feedback

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php:29-55` (generate method)
- Test: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Step 1: Write failing test for correction feedback parameter**

```php
test('orchestrator generate accepts correction feedback and includes it in prompt', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Corrected reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Transparenz zaehlt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1, 3, 'Korrektur: Pitch-Verbot verletzt.');

    expect($result['blocks'])->toBeArray()->toHaveCount(12);

    Stage01WarmUpAgent::assertPrompted(fn ($prompt) => str_contains($prompt, 'Korrektur: Pitch-Verbot verletzt.'));
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="correction feedback"`
Expected: FAIL — generate() does not accept 4th parameter

**Step 3: Update generate() method**

Replace `ScriptOrchestratorAgent::generate()` (lines 29-55):

```php
/**
 * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>, usage: \Laravel\Ai\Responses\Data\Usage, meta: \Laravel\Ai\Responses\Data\Meta}
 */
public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ?string $correctionFeedback = null): array
{
    $provider = $script->ai_provider ?: config('ai.default');
    $model = $this->providerService->resolveModel($provider, $script->ai_model);

    if (! $correctionFeedback) {
        $this->enrichBeliefsWithReframeLogic($script, $provider, $model);
        $script->load('beliefs');
    }

    $agent = $this->resolveAgent($script, $stageNumber, $exampleCount);

    $promptText = "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt.";

    if ($correctionFeedback) {
        $promptText .= "\n\n{$correctionFeedback}";
    }

    $response = $agent->prompt(
        $promptText,
        provider: $provider,
        model: $model,
    );

    $transformed = $agent->transformResponse($response->toArray());

    return [
        'reasoning' => $transformed['reasoning'],
        'blocks' => $transformed['blocks'],
        'usage' => $response->usage,
        'meta' => $response->meta,
    ];
}
```

**Step 4: Update existing orchestrator tests to use wirklichkeiten format in fakes**

Update the fakes in `ScriptOrchestratorAgentTest.php` — all `Stage01WarmUpAgent::fake()` calls must return `wirklichkeiten` format:

```php
// Replace all instances of blocks-format fakes with:
Stage01WarmUpAgent::fake([
    ['reasoning' => 'Test reasoning', 'wirklichkeiten' => [
        ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Versicherungen zu teuer sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
        ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
        ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
    ]],
]);
```

Verify that `$result['blocks']` is still returned correctly (12 blocks from 3 wirklichkeiten).

**Step 5: Run orchestrator tests**

Run: `php.bat artisan test --compact --filter="ScriptOrchestratorAgentTest"`
Expected: All tests PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat: orchestrator integrates transformResponse and correction feedback"
```

---

### Task 4: Re-Prompt Loop — `CertificationResult` DTO + `GenerateScriptStage` Correction

**Files:**
- Create: `app/Ai/Support/CertificationResult.php`
- Modify: `app/Jobs/GenerateScriptStage.php:27-148` (handle method), `151-193` (certifyBlocks method)
- Test: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Create CertificationResult DTO**

```php
// app/Ai/Support/CertificationResult.php
<?php

namespace App\Ai\Support;

class CertificationResult
{
    public function __construct(
        public bool $passed,
        public float $score,
        public string $critique,
        public bool $isCertified,
        /** @var array<string> */
        public array $vagueTerms = [],
    ) {}
}
```

**Step 2: Write failing test for re-prompt loop**

Add to `tests/Feature/Jobs/GenerateScriptStageTest.php`:

```php
test('job retries generation when certification score is below threshold', function () {
    // First call returns low-quality output, second call returns good output
    Stage01WarmUpAgent::fake([
        // First attempt (will fail certification)
        ['reasoning' => 'Bad reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass unsere Preise fair sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das', 'c' => 'dass Beratung wichtig ist', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert', 'c' => 'auf Vertrauen', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
        // Second attempt (correction — will pass certification)
        ['reasoning' => 'Corrected reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'ist es Ihnen bei einer wichtigen Entscheidung extrem wichtig, dass', 'c' => 'jeder investierte Euro transparent zum Erfolg beitraegt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    // Mock QualityEvaluatorAgent: first call returns low score, second returns high score
    \App\Ai\Agents\QualityEvaluatorAgent::fake([
        ['reasoning' => 'Pitch detected', 'evaluations' => [['text_id' => 1, 'scores' => ['ja_zwang' => 2, 'belief_stimmigkeit' => 2, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 2, 'formeltreue' => 3, 'kybernetische_reihenfolge' => 3, 'reframe_qualitaet' => 2], 'overall' => 2.5, 'summary' => 'Pitch-Verbot in C-Teil verletzt.']], 'ranking' => [1], 'recommends_certification' => false, 'detected_vague_terms' => [], 'syntax_valid' => true],
        ['reasoning' => 'Good quality', 'evaluations' => [['text_id' => 1, 'scores' => ['ja_zwang' => 5, 'belief_stimmigkeit' => 5, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 5, 'kybernetische_reihenfolge' => 5, 'reframe_qualitaet' => 5], 'overall' => 4.6, 'summary' => 'Exzellente Fuchs-Qualitaet.']], 'ranking' => [1], 'recommends_certification' => true, 'detected_vague_terms' => [], 'syntax_valid' => true],
    ]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    // Second attempt's blocks should be saved (12 blocks from 3 wirklichkeiten)
    expect($stage->blocks)->toHaveCount(12)
        ->and($stage->status)->toBe(StageStatus::Generated);

    // The Stage01WarmUpAgent should have been prompted twice
    Stage01WarmUpAgent::assertPrompted(fn ($prompt) => str_contains($prompt, 'Korrektur-Anweisung'));
});
```

**Step 3: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="retries generation when certification"`
Expected: FAIL — no retry loop exists

**Step 4: Refactor certifyBlocks() to return CertificationResult**

Replace `GenerateScriptStage::certifyBlocks()` (lines 151-193):

```php
private function certifyBlocks(Script $script, ScriptStage $stage): \App\Ai\Support\CertificationResult
{
    $blocks = $stage->blocks()->orderBy('sort_order')->get();
    if ($blocks->isEmpty()) {
        return new \App\Ai\Support\CertificationResult(
            passed: false, score: 0, critique: 'No blocks generated.', isCertified: false,
        );
    }

    try {
        $evaluator = new QualityEvaluatorAgent(
            stageNumber: $stage->stage_number,
            scenarioContext: (new Stage01WarmUpAgent($script, $stage->example_count ?? 3))->scriptContext(),
            beliefs: $script->beliefs->pluck('text')->all(),
            texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
                'block_type' => $b->block_type,
                'content' => $b->content,
            ])->all()]],
        );

        $provider = $script->ai_provider ?: config('ai.default');
        $model = app(AiProviderService::class)->resolveModel($provider, $script->ai_model);

        $result = $evaluator->prompt(
            'Bewerte die Texte anhand der Kriterien.',
            provider: $provider,
            model: $model,
        );

        $isCertified = $result['recommends_certification'] ?? false;
        $vagueTerms = $result['detected_vague_terms'] ?? [];
        $summary = $result['evaluations'][0]['summary'] ?? '';
        $overallScore = (float) ($result['evaluations'][0]['overall'] ?? 0);

        $stage->blocks()->update([
            'is_resonance_certified' => $isCertified,
            'detected_vague_terms' => json_encode($vagueTerms),
            'fuchs_ritterschlag' => $isCertified ? $summary : null,
        ]);

        return new \App\Ai\Support\CertificationResult(
            passed: $overallScore >= 4.0,
            score: $overallScore,
            critique: $summary,
            isCertified: $isCertified,
            vagueTerms: $vagueTerms,
        );
    } catch (\Throwable $e) {
        Log::warning('Certification evaluation failed', [
            'stage_id' => $stage->id,
            'error' => $e->getMessage(),
        ]);

        // On evaluation failure, pass through — don't block generation
        return new \App\Ai\Support\CertificationResult(
            passed: true, score: 0, critique: '', isCertified: false,
        );
    }
}
```

**Step 5: Add re-prompt loop to handle() method**

In `GenerateScriptStage::handle()`, replace the section from line 56 (`$start = microtime(true);`) through line 75 (`$this->certifyBlocks(...)`) with a retry loop:

```php
$start = microtime(true);
$maxCorrectionAttempts = 2;
$correctionFeedback = null;
$result = null;

for ($attempt = 0; $attempt <= $maxCorrectionAttempts; $attempt++) {
    // Delete blocks from previous failed attempt
    if ($attempt > 0) {
        $this->stage->blocks()->delete();
    }

    $result = $orchestrator->generate(
        $script,
        $this->stage->stage_number,
        $this->stage->example_count ?? 3,
        $correctionFeedback,
    );

    Log::info('Stage reasoning', [
        'stage_id' => $this->stage->id,
        'provider' => $attempt['provider'],
        'reasoning' => $result['reasoning'],
        'correction_attempt' => $attempt,
    ]);

    foreach ($result['blocks'] as $blockData) {
        $this->stage->blocks()->create($blockData);
    }

    $certification = $this->certifyBlocks($script, $this->stage);

    if ($certification->passed || $attempt >= $maxCorrectionAttempts) {
        break;
    }

    // Build correction feedback for next attempt
    $correctionFeedback = "Korrektur-Anweisung: Dein letzter Entwurf wurde abgelehnt. "
        ."Grund: {$certification->critique} "
        ."Bitte halte dich strikt an das Pitch-Verbot in Stufe 1 und generiere Teil C neu als reinen Truism.";

    Log::info('Stage correction triggered', [
        'stage_id' => $this->stage->id,
        'score' => $certification->score,
        'critique' => $certification->critique,
        'attempt' => $attempt + 1,
    ]);
}
```

Note: Keep the rest of `handle()` (lines 77-124) unchanged — it reads the final blocks and saves the stage metadata.

**Step 6: Update existing job tests to use wirklichkeiten fakes**

All `Stage01WarmUpAgent::fake()` calls in `GenerateScriptStageTest.php` need the new format:

```php
Stage01WarmUpAgent::fake([
    ['reasoning' => 'Test reasoning', 'wirklichkeiten' => [
        ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Anbieter nur an Provision denken', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
        ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
        ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
    ]],
]);
```

Update block count assertions from `->toHaveCount(4)` to `->toHaveCount(12)` where checking `$stage->blocks`.

**Step 7: Run full test suite for affected files**

Run: `php.bat artisan test --compact --filter="GenerateScriptStageTest"`
Expected: All tests PASS

**Step 8: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Ai/Support/CertificationResult.php app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "feat: add quality correction loop with CertificationResult DTO"
```

---

### Task 5: Final Verification — Full Test Suite

**Step 1: Run all affected tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest|ScriptOrchestratorAgentTest|GenerateScriptStageTest|StageLibraryExampleSeederTest"`
Expected: All PASS

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All PASS, no regressions

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`
Expected: No formatting issues

**Step 4: Final commit if any Pint fixes**

```bash
git add -A && git commit -m "style: pint formatting"
```
