# AI Quality Evaluator Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add an AI-powered quality evaluator that blindly scores benchmark outputs on 6 content criteria (1-5 each), triggered manually via a button on the show page.

**Architecture:** A `QualityEvaluatorAgent` (Agent + Conversational + HasStructuredOutput) receives all completed results of a run anonymized as "Text 1", "Text 2", etc. with scenario context. It returns structured JSON with per-text scores, summaries, and a ranking. An `EvaluateBenchmarkRun` job orchestrates the call and stores results on `BenchmarkResult`. Evaluation criteria are stage-specific (currently Stage 1 only).

**Tech Stack:** Laravel Ai Agents (Structured Output), Livewire 4, Flux UI Pro, Pest 4

**Design doc:** `docs/plans/2026-02-21-ai-quality-evaluator-design.md`

---

### Task 1: Database Migration — Add evaluation columns to benchmark_results

**Files:**
- Create: `database/migrations/2026_02_21_XXXXXX_add_evaluation_to_benchmark_results_table.php`
- Modify: `app/Models/BenchmarkResult.php:16-50` (fillable + casts)

**Step 1: Create migration**

Run:
```bash
php.bat artisan make:migration add_evaluation_to_benchmark_results_table --no-interaction
```

**Step 2: Write migration content**

```php
public function up(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->json('evaluation_scores')->nullable()->after('user_rating');
        $table->text('evaluation_summary')->nullable()->after('evaluation_scores');
        $table->decimal('evaluation_overall', 2, 1)->nullable()->after('evaluation_summary');
        $table->decimal('evaluation_cost', 10, 6)->nullable()->after('evaluation_overall');
        $table->string('evaluation_provider')->nullable()->after('evaluation_cost');
        $table->string('evaluation_model')->nullable()->after('evaluation_provider');
        $table->unsignedInteger('evaluation_tokens')->nullable()->after('evaluation_model');
    });
}

public function down(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->dropColumn([
            'evaluation_scores',
            'evaluation_summary',
            'evaluation_overall',
            'evaluation_cost',
            'evaluation_provider',
            'evaluation_model',
            'evaluation_tokens',
        ]);
    });
}
```

**Step 3: Update BenchmarkResult model**

In `app/Models/BenchmarkResult.php`:

Add to `$fillable` array (after `'user_rating'`, line 31):
```php
'evaluation_scores',
'evaluation_summary',
'evaluation_overall',
'evaluation_cost',
'evaluation_provider',
'evaluation_model',
'evaluation_tokens',
```

Add to `casts()` method (after `'user_rating'` cast, line 49):
```php
'evaluation_scores' => 'array',
'evaluation_overall' => 'decimal:1',
'evaluation_cost' => 'decimal:6',
'evaluation_tokens' => 'integer',
```

**Step 4: Update BenchmarkResultFactory**

In `database/factories/BenchmarkResultFactory.php`, add a new `evaluated()` state:
```php
public function evaluated(): static
{
    return $this->completed()->state(fn () => [
        'evaluation_scores' => [
            'ja_zwang' => fake()->numberBetween(1, 5),
            'belief_stimmigkeit' => fake()->numberBetween(1, 5),
            'natuerlichkeit' => fake()->numberBetween(1, 5),
            'zielgruppen_passung' => fake()->numberBetween(1, 5),
            'dramaturgie' => fake()->numberBetween(1, 5),
            'formeltreue' => fake()->numberBetween(1, 5),
        ],
        'evaluation_summary' => fake()->sentence(),
        'evaluation_overall' => fake()->randomFloat(1, 1, 5),
        'evaluation_cost' => fake()->randomFloat(6, 0.001, 0.05),
        'evaluation_provider' => 'anthropic',
        'evaluation_model' => 'claude-sonnet-4-6',
        'evaluation_tokens' => fake()->numberBetween(1000, 5000),
    ]);
}
```

**Step 5: Run migration**

```bash
php.bat artisan migrate
```

**Step 6: Commit**

```bash
git add database/migrations/*evaluation* app/Models/BenchmarkResult.php database/factories/BenchmarkResultFactory.php
git commit -m "feat: add evaluation columns to benchmark_results table"
```

---

### Task 2: QualityEvaluatorAgent — The AI evaluation agent

**Files:**
- Create: `app/Ai/Agents/QualityEvaluatorAgent.php`
- Test: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Context:**
- This agent does NOT extend `StageAgent` (which requires a `Script`).
- It implements `Agent`, `Conversational`, `HasStructuredOutput` directly (same interfaces as `StageAgent` at `app/Ai/Agents/StageAgent.php:15`).
- Uses `Promptable` trait (same as `StageAgent:17`).
- Reference the existing agent pattern in `Stage01WarmUpAgent.php` for schema/messages structure.

**Step 1: Write the failing test**

Create `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`:

```php
<?php

use App\Ai\Agents\QualityEvaluatorAgent;

it('provides instructions containing evaluation criteria for stage 1', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: "- Branche: Versicherung\n- Produkt: Lebensversicherung",
        beliefs: ['Versicherungsvertreter wechseln ständig'],
        texts: [
            ['id' => 1, 'blocks' => [
                ['block_type' => 'A', 'content' => 'Vermutlich'],
                ['block_type' => 'B', 'content' => 'kennen Sie das Gefühl'],
                ['block_type' => 'C', 'content' => 'dass man nie einen festen Ansprechpartner hat'],
                ['block_type' => 'D', 'content' => 'oder?'],
            ]],
        ],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ja-Zwang')
        ->toContain('Belief-Stimmigkeit')
        ->toContain('Natuerlichkeit')
        ->toContain('Zielgruppen-Passung')
        ->toContain('Dramaturgie')
        ->toContain('Formeltreue')
        ->toContain('Text 1')
        ->not->toContain('deepseek')
        ->not->toContain('claude');
});

it('provides structured output schema with evaluations array', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = app(\Illuminate\Contracts\JsonSchema\JsonSchema::class);
    $result = $agent->schema($schema);

    expect($result)->toHaveKeys(['reasoning', 'evaluations']);
});

it('formats texts anonymously without model names', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: "- Branche: Test",
        beliefs: ['Test belief'],
        texts: [
            ['id' => 42, 'blocks' => [
                ['block_type' => 'A', 'content' => 'Test A'],
                ['block_type' => 'B', 'content' => 'Test B'],
                ['block_type' => 'C', 'content' => 'Test C'],
                ['block_type' => 'D', 'content' => 'Test D'],
            ]],
        ],
    );

    $instructions = (string) $agent->instructions();

    // Must contain anonymous text ID, not the DB ID
    expect($instructions)
        ->toContain('Text 1')
        ->not->toContain('42');
});
```

**Step 2: Run test to verify it fails**

```bash
php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"
```
Expected: FAIL — class not found.

**Step 3: Implement QualityEvaluatorAgent**

Create `app/Ai/Agents/QualityEvaluatorAgent.php`:

```php
<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.3)]
#[Timeout(120)]
class QualityEvaluatorAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    /**
     * @param  array<string>  $beliefs
     * @param  array<int, array{id: int, blocks: array}>  $texts
     */
    public function __construct(
        public int $stageNumber,
        public string $scenarioContext,
        public array $beliefs,
        public array $texts,
    ) {}

    public function instructions(): string
    {
        $criteria = $this->criteriaForStage($this->stageNumber);
        $criteriaText = $this->formatCriteria($criteria);
        $textsText = $this->formatTexts();
        $beliefsText = implode("\n", array_map(
            fn (string $b, int $i) => ($i + 1).'. '.$b,
            $this->beliefs,
            array_keys($this->beliefs),
        ));

        return <<<INSTRUCTIONS
        ## Deine Rolle

        Du bist ein Experte fuer die Bewertung von Verkaufstexten aus der kybernetischen Verkaufstechnik.
        Du bewertest Texte objektiv und fair — du weisst NICHT welches KI-Modell den Text generiert hat.

        ## WICHTIG: Blindbewertung

        - Du bewertest jeden Text NUR anhand seiner Qualitaet
        - Du hast KEINE Information darueber welches Modell den Text erstellt hat
        - Bewerte JEDEN Text unabhaengig und fair

        ## Szenario-Kontext

        {$this->scenarioContext}

        Kundenbedenken/Beliefs:
        {$beliefsText}

        ## Bewertungskriterien

        Bewerte jeden Text auf einer Skala von 1-5 fuer jedes der folgenden Kriterien:

        {$criteriaText}

        ## Zu bewertende Texte

        {$textsText}

        ## Bewertungsanweisungen

        1. Lies ALLE Texte zuerst vollstaendig durch
        2. Bewerte JEDEN Text einzeln auf allen Kriterien (1-5 Punkte)
        3. Berechne den Durchschnitt der 6 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet)
        4. Schreibe ein kurzes Fazit (1-2 Saetze) pro Text — was ist gut, was koennte besser sein
        5. Erstelle ein Ranking der Texte vom besten zum schlechtesten (nach overall Score)
        6. Schreibe im "reasoning" Feld deine Ueberlegungen zur Bewertung

        ## Antwortformat

        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Bewerte die Texte anhand der Kriterien.'),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reasoning' => $schema->string()->required(),
            'evaluations' => $schema->array()->items(
                $schema->object([
                    'text_id' => $schema->integer()->required(),
                    'scores' => $schema->object([
                        'ja_zwang' => $schema->integer()->min(1)->max(5)->required(),
                        'belief_stimmigkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'natuerlichkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'zielgruppen_passung' => $schema->integer()->min(1)->max(5)->required(),
                        'dramaturgie' => $schema->integer()->min(1)->max(5)->required(),
                        'formeltreue' => $schema->integer()->min(1)->max(5)->required(),
                    ])->withoutAdditionalProperties()->required(),
                    'overall' => $schema->number()->min(1)->max(5)->required(),
                    'summary' => $schema->string()->required(),
                ])->withoutAdditionalProperties()
            )->required(),
            'ranking' => $schema->array()->items($schema->integer())->required(),
        ];
    }

    /**
     * @return array<string, array{label: string, description_1: string, description_5: string}>
     */
    private function criteriaForStage(int $stageNumber): array
    {
        // Stage 1: Wirklichkeiten (A+B+C+D)
        return match ($stageNumber) {
            default => [
                'ja_zwang' => [
                    'label' => 'Ja-Zwang',
                    'description_1' => 'Der Kunde kann leicht mit Nein antworten',
                    'description_5' => 'Die Formulierung laesst nur Ja als Antwort zu',
                ],
                'belief_stimmigkeit' => [
                    'label' => 'Belief-Stimmigkeit',
                    'description_1' => 'Der Belief wirkt aufgezwungen oder passt nicht zum A+B Kontext',
                    'description_5' => 'Der Belief fuegt sich nahtlos und sinngemäss in den Gesamtsatz ein',
                ],
                'natuerlichkeit' => [
                    'label' => 'Natuerlichkeit',
                    'description_1' => 'Klingt wie Behoerdendeutsch oder steife Schriftsprache',
                    'description_5' => 'Klingt wie fluessiges gesprochenes Deutsch eines erfahrenen Verkaeufers',
                ],
                'zielgruppen_passung' => [
                    'label' => 'Zielgruppen-Passung',
                    'description_1' => 'Tonalitaet passt nicht zur beschriebenen Altersgruppe und Rolle',
                    'description_5' => 'Tonalitaet ist perfekt auf Altersgruppe und Rolle zugeschnitten',
                ],
                'dramaturgie' => [
                    'label' => 'Dramaturgie',
                    'description_1' => 'Keine erkennbare emotionale Steigerung ueber die Wirklichkeiten hinweg',
                    'description_5' => 'Klare Steigerung von leichtem Ja zu tieferem Ja zu verbindendem Ja',
                ],
                'formeltreue' => [
                    'label' => 'Formeltreue (A+B+C+D)',
                    'description_1' => 'Teile fehlen, sind vertauscht oder generisch',
                    'description_5' => 'Jeder Teil (Startsequenz, Wahrnehmungsbruecke, Volksglaubenssatz, Bestaetigungstag) erfuellt seine Funktion kreativ',
                ],
            ],
        };
    }

    /**
     * @param  array<string, array{label: string, description_1: string, description_5: string}>  $criteria
     */
    private function formatCriteria(array $criteria): string
    {
        $lines = [];
        foreach ($criteria as $key => $c) {
            $lines[] = "### {$c['label']} ({$key})";
            $lines[] = "- 1 Punkt: {$c['description_1']}";
            $lines[] = "- 5 Punkte: {$c['description_5']}";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function formatTexts(): string
    {
        $sections = [];
        foreach (array_values($this->texts) as $index => $text) {
            $textNum = $index + 1;
            $sections[] = "### Text {$textNum}";
            $sections[] = '';

            $blocks = $text['blocks'];
            $wirklichkeitCount = (int) ceil(count($blocks) / 4);

            for ($w = 0; $w < $wirklichkeitCount; $w++) {
                $sections[] = "Wirklichkeit ".($w + 1).":";
                for ($b = 0; $b < 4; $b++) {
                    $block = $blocks[$w * 4 + $b] ?? null;
                    if ($block) {
                        $sections[] = "  [{$block['block_type']}] {$block['content']}";
                    }
                }
                $sections[] = '';
            }
        }

        return implode("\n", $sections);
    }
}
```

**Step 4: Run tests to verify they pass**

```bash
php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"
```
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "feat: add QualityEvaluatorAgent for content quality scoring"
```

---

### Task 3: EvaluateBenchmarkRun Job

**Files:**
- Create: `app/Jobs/EvaluateBenchmarkRun.php`
- Test: `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php`

**Context:**
- Follow the same pattern as `RunBenchmarkModel` (`app/Jobs/RunBenchmarkModel.php`)
- Uses `AiProviderService::calculateCost()` for cost tracking (`app/Services/AiProviderService.php:105-121`)
- Dispatched synchronously via Livewire `#[Async]` (same as `processResult` in `app/Livewire/Benchmarks/Show.php:104`)

**Step 1: Write the failing test**

Create `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php`:

```php
<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\EvaluateBenchmarkRun;
use App\Models\Belief;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\StructuredAgentResponse;

beforeEach(function () {
    $this->industry = Industry::factory()->create();
    $this->product = Product::factory()->create(['industry_id' => $this->industry->id]);
    $this->audience = TargetAudience::factory()->create();
    $this->beliefs = Belief::factory()->count(2)->create();

    $this->scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->audience->id,
    ]);
    $this->scenario->beliefs()->attach($this->beliefs->pluck('id'));

    $this->run = BenchmarkRun::factory()->completed()->create([
        'benchmark_scenario_id' => $this->scenario->id,
    ]);

    $this->results = collect([
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
        ]),
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'anthropic',
            'ai_model' => 'claude-sonnet-4-6',
        ]),
    ]);
});

it('evaluates all completed results of a run and stores scores', function () {
    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Text 1 hat bessere Dramaturgie...',
            'evaluations' => [
                [
                    'text_id' => 1,
                    'scores' => [
                        'ja_zwang' => 4,
                        'belief_stimmigkeit' => 5,
                        'natuerlichkeit' => 4,
                        'zielgruppen_passung' => 3,
                        'dramaturgie' => 4,
                        'formeltreue' => 5,
                    ],
                    'overall' => 4.2,
                    'summary' => 'Starker Text mit gutem Ja-Zwang.',
                ],
                [
                    'text_id' => 2,
                    'scores' => [
                        'ja_zwang' => 3,
                        'belief_stimmigkeit' => 4,
                        'natuerlichkeit' => 3,
                        'zielgruppen_passung' => 4,
                        'dramaturgie' => 3,
                        'formeltreue' => 4,
                    ],
                    'overall' => 3.5,
                    'summary' => 'Solider Text, etwas steif.',
                ],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 3000, completionTokens: 500),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job = new EvaluateBenchmarkRun(
        run: $this->run,
        provider: 'anthropic',
        model: 'claude-sonnet-4-6',
    );

    // Use reflection or partial mock to inject mocked agent
    $job->handleWithAgent($mockAgent);

    $this->results[0]->refresh();
    $this->results[1]->refresh();

    expect($this->results[0]->evaluation_overall)->toBe('4.2')
        ->and($this->results[0]->evaluation_scores)->toHaveKeys(['ja_zwang', 'belief_stimmigkeit'])
        ->and($this->results[0]->evaluation_summary)->toBe('Starker Text mit gutem Ja-Zwang.')
        ->and($this->results[0]->evaluation_provider)->toBe('anthropic')
        ->and($this->results[0]->evaluation_model)->toBe('claude-sonnet-4-6')
        ->and($this->results[0]->evaluation_tokens)->toBeGreaterThan(0);

    expect($this->results[1]->evaluation_overall)->toBe('3.5')
        ->and($this->results[1]->evaluation_summary)->toBe('Solider Text, etwas steif.');
});

it('skips non-completed results', function () {
    $pendingResult = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $this->run->id,
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-5.1',
        'status' => BenchmarkResultStatus::Pending,
    ]);

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Evaluation',
            'evaluations' => [
                ['text_id' => 1, 'scores' => ['ja_zwang' => 4, 'belief_stimmigkeit' => 4, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 4], 'overall' => 4.0, 'summary' => 'Good'],
                ['text_id' => 2, 'scores' => ['ja_zwang' => 3, 'belief_stimmigkeit' => 3, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 3, 'formeltreue' => 3], 'overall' => 3.0, 'summary' => 'OK'],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 2000, completionTokens: 400),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');
    $job->handleWithAgent($mockAgent);

    $pendingResult->refresh();
    expect($pendingResult->evaluation_overall)->toBeNull();
});

it('handles agent exceptions gracefully', function () {
    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andThrow(new RuntimeException('API error'));

    $job = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');

    // Should not throw — logs the error instead
    $job->handleWithAgent($mockAgent);

    $this->results[0]->refresh();
    expect($this->results[0]->evaluation_overall)->toBeNull();
});
```

**Step 2: Run test to verify it fails**

```bash
php.bat artisan test --compact --filter="EvaluateBenchmarkRunTest"
```
Expected: FAIL — class not found.

**Step 3: Implement EvaluateBenchmarkRun job**

Create `app/Jobs/EvaluateBenchmarkRun.php`:

```php
<?php

namespace App\Jobs;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\StageAgent;
use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Services\AiProviderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class EvaluateBenchmarkRun implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(
        public BenchmarkRun $run,
        public string $provider,
        public string $model,
    ) {}

    public function handle(): void
    {
        $scenario = $this->run->scenario()
            ->with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->first();

        $completedResults = $this->run->results()
            ->where('status', BenchmarkResultStatus::Completed)
            ->whereNotNull('generated_blocks')
            ->get();

        if ($completedResults->isEmpty()) {
            return;
        }

        $agent = new QualityEvaluatorAgent(
            stageNumber: 1,
            scenarioContext: $this->buildScenarioContext($scenario),
            beliefs: $scenario->beliefs->pluck('text')->all(),
            texts: $completedResults->values()->map(fn (BenchmarkResult $r, int $i) => [
                'id' => $r->id,
                'blocks' => $r->generated_blocks,
            ])->all(),
        );

        $this->handleWithAgent($agent);
    }

    public function handleWithAgent(object $agent): void
    {
        $scenario = $this->run->scenario()
            ->with(['beliefs', 'industry', 'product', 'targetAudience'])
            ->first();

        $completedResults = $this->run->results()
            ->where('status', BenchmarkResultStatus::Completed)
            ->whereNotNull('generated_blocks')
            ->get();

        if ($completedResults->isEmpty()) {
            return;
        }

        try {
            $response = $agent->prompt(
                'Bewerte die Texte anhand der definierten Kriterien.',
                provider: $this->provider,
                model: $this->model,
            );

            $usage = $response->usage;
            $providerService = app(AiProviderService::class);
            $totalCost = $providerService->calculateCost(
                $this->provider,
                $this->model,
                $usage->promptTokens,
                $usage->completionTokens,
            );

            $costPerResult = $completedResults->count() > 0
                ? $totalCost / $completedResults->count()
                : 0;

            $totalTokens = $usage->promptTokens + $usage->completionTokens;
            $tokensPerResult = $completedResults->count() > 0
                ? (int) ceil($totalTokens / $completedResults->count())
                : 0;

            $evaluations = collect($response['evaluations']);

            foreach ($completedResults->values() as $index => $result) {
                $textId = $index + 1;
                $evaluation = $evaluations->firstWhere('text_id', $textId);

                if (! $evaluation) {
                    continue;
                }

                $result->update([
                    'evaluation_scores' => $evaluation['scores'],
                    'evaluation_summary' => $evaluation['summary'],
                    'evaluation_overall' => $evaluation['overall'],
                    'evaluation_cost' => $costPerResult,
                    'evaluation_provider' => $this->provider,
                    'evaluation_model' => $this->model,
                    'evaluation_tokens' => $tokensPerResult,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Benchmark evaluation failed', [
                'run_id' => $this->run->id,
                'provider' => $this->provider,
                'model' => $this->model,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function buildScenarioContext(mixed $scenario): string
    {
        return implode("\n", array_filter([
            "- Branche: {$scenario->industry->name}",
            $scenario->product ? "- Produkt/Dienstleistung: {$scenario->product->name}" : null,
            $scenario->product?->description ? "- Produktbeschreibung: {$scenario->product->description}" : null,
            "- Gespraechstyp: {$scenario->speech_type->label()}",
            "- Anrede: {$scenario->formality->label()}",
            "- Emotionaler Zustand: {$scenario->customer_mood->label()}",
            $scenario->targetAudience ? "- Zielgruppe: {$scenario->targetAudience->name}" : null,
            $scenario->targetAudience?->role ? "- Rolle: {$scenario->targetAudience->role->label()}" : null,
            $scenario->targetAudience?->age_group ? "- Altersgruppe: {$scenario->targetAudience->age_group->label()}" : null,
        ]));
    }
}
```

**Step 4: Run tests to verify they pass**

```bash
php.bat artisan test --compact --filter="EvaluateBenchmarkRunTest"
```
Expected: PASS

**Step 5: Commit**

```bash
git add app/Jobs/EvaluateBenchmarkRun.php tests/Feature/Jobs/EvaluateBenchmarkRunTest.php
git commit -m "feat: add EvaluateBenchmarkRun job for AI quality evaluation"
```

---

### Task 4: Livewire Show Component — Evaluation action + computed properties

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php:1-159`
- Test: `tests/Feature/Livewire/Benchmarks/ShowEvaluationTest.php`

**Context:**
- The Show component already has `#[Async] processResult()` at line 104 — follow same pattern for evaluation
- Uses `AiProviderService` for getting active providers/models
- `$benchmarkRun` is the main model (line 17)
- Computed properties pattern: see `results()` at line 33, `currentCosts()` at line 72

**Step 1: Write the failing test**

Create `tests/Feature/Livewire/Benchmarks/ShowEvaluationTest.php`:

```php
<?php

use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Models\Belief;
use Livewire\Livewire;

beforeEach(function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->create(['industry_id' => $industry->id]);
    $audience = TargetAudience::factory()->create();
    $beliefs = Belief::factory()->count(2)->create();

    $scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $audience->id,
    ]);
    $scenario->beliefs()->attach($beliefs->pluck('id'));

    $this->run = BenchmarkRun::factory()->completed()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);

    $this->results = collect([
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
        ]),
    ]);
});

it('exposes evaluatorModels computed property with active providers', function () {
    Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run])
        ->assertOk();
});

it('exposes totalEvaluationCost computed property', function () {
    // Create evaluated result
    BenchmarkResult::factory()->evaluated()->create([
        'benchmark_run_id' => $this->run->id,
    ]);

    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    expect($component->get('totalEvaluationCost'))->toBeGreaterThanOrEqual(0);
});

it('has evaluateRun method', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    // Just verify the method exists and the component has the right properties
    expect($component->get('evaluatorProvider'))->toBeString()
        ->and($component->get('evaluatorModel'))->toBeString();
});
```

**Step 2: Run test to verify it fails**

```bash
php.bat artisan test --compact --filter="ShowEvaluationTest"
```
Expected: FAIL — properties/methods not found.

**Step 3: Implement the Livewire changes**

Modify `app/Livewire/Benchmarks/Show.php`:

Add these public properties after `$selectedSize` (line 24):
```php
public string $evaluatorProvider = 'anthropic';
public string $evaluatorModel = 'claude-sonnet-4-6';
```

Add these computed properties (after `bestValues()`, around line 102):
```php
/** @return array<string, array{label: string, models: array<string, array{label: string}>}> */
#[Computed]
public function evaluatorModels(): array
{
    return app(\App\Services\AiProviderService::class)
        ->getActiveProviders()
        ->mapWithKeys(fn ($setting) => [
            $setting->provider_slug => [
                'label' => config("ai.providers.{$setting->provider_slug}.label", $setting->provider_slug),
                'models' => config("ai.providers.{$setting->provider_slug}.models", []),
            ],
        ])
        ->all();
}

#[Computed]
public function totalEvaluationCost(): float
{
    return (float) $this->benchmarkRun->results()
        ->whereNotNull('evaluation_cost')
        ->sum('evaluation_cost');
}

#[Computed]
public function hasEvaluation(): bool
{
    return $this->benchmarkRun->results()
        ->whereNotNull('evaluation_overall')
        ->exists();
}
```

Add the `evaluateRun()` action (after `rateResult()`, around line 153):
```php
#[Async]
public function evaluateRun(): void
{
    set_time_limit(120);

    if (! $this->benchmarkRun->isFinished()) {
        return;
    }

    \App\Jobs\EvaluateBenchmarkRun::dispatchSync(
        $this->benchmarkRun,
        $this->evaluatorProvider,
        $this->evaluatorModel,
    );

    unset($this->results, $this->selectedResults, $this->bestValues);
}
```

**Step 4: Run tests to verify they pass**

```bash
php.bat artisan test --compact --filter="ShowEvaluationTest"
```
Expected: PASS

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php tests/Feature/Livewire/Benchmarks/ShowEvaluationTest.php
git commit -m "feat: add evaluation action and computed properties to Show component"
```

---

### Task 5: Show Page UI — Evaluation button + results section

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php`

**Context:**
- Follow existing UI patterns (collapsible sections, flux:badge, star ratings)
- Button goes in the header area (after line 48)
- New "KI-Bewertung" section goes between "Qualitaetspruefungen" and "Meine Wertung" (after line 279)
- Evaluation costs displayed in the Metriken section
- Use `@skill tailwindcss-development` and `@skill fluxui-development` when implementing

**Step 1: Add evaluation button in header**

After the closing `</div>` of the header (line 48), add the evaluation action area:

```blade
@if($benchmarkRun->isFinished())
    <div class="flex items-center gap-2" wire:key="eval-controls">
        <div x-data="{ provider: @entangle('evaluatorProvider'), model: @entangle('evaluatorModel') }" class="flex items-center gap-2">
            <flux:select wire:model.live="evaluatorProvider" size="sm" class="w-40">
                @foreach($this->evaluatorModels as $slug => $provider)
                    <flux:select.option value="{{ $slug }}">{{ $provider['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="evaluatorModel" size="sm" class="w-48">
                @foreach($this->evaluatorModels[$evaluatorProvider]['models'] ?? [] as $modelSlug => $modelConfig)
                    <flux:select.option value="{{ $modelSlug }}">{{ $modelConfig['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:button
            wire:click="evaluateRun"
            wire:loading.attr="disabled"
            size="sm"
            variant="primary"
            icon="sparkles"
        >
            <span wire:loading.remove wire:target="evaluateRun">{{ __('KI-Bewertung') }}</span>
            <span wire:loading wire:target="evaluateRun">{{ __('Bewerte...') }}</span>
        </flux:button>
    </div>
@endif
```

**Step 2: Add evaluation cost in Metriken section**

After the "Dauer" row (after line 243), add an evaluation cost row:

```blade
{{-- Bewertungskosten row --}}
@if($this->hasEvaluation)
    <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ __('Bewertung') }}
        </td>
        @foreach($this->selectedResults as $result)
            <td wire:key="eval-cost-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                @if($result->evaluation_cost)
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">${{ number_format($result->evaluation_cost, 4, ',', '.') }}</span>
                    <div class="mt-0.5">
                        <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">
                            {{ config("ai.providers.{$result->evaluation_provider}.models.{$result->evaluation_model}.label", $result->evaluation_model) }}
                        </span>
                    </div>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>
@endif
```

**Step 3: Add "KI-Bewertung" collapsible section**

Between the Qualitaetspruefungen section (after line 279) and "Meine Wertung" (line 282), insert a new section. Define the evaluation criteria labels array at the top of the file (inside the `@php` block, around line 4):

Add to the top `@php` block:
```php
$evaluationCriteria = [
    'ja_zwang' => 'Ja-Zwang',
    'belief_stimmigkeit' => 'Belief-Stimmigkeit',
    'natuerlichkeit' => 'Natürlichkeit',
    'zielgruppen_passung' => 'Zielgruppen-Passung',
    'dramaturgie' => 'Dramaturgie',
    'formeltreue' => 'Formeltreue',
];
```

Then insert the section:

```blade
{{-- KI-Bewertung sub-header (collapsible) --}}
@if($this->hasEvaluation)
    <tr class="cursor-pointer select-none border-t border-zinc-200 dark:border-zinc-700" @click="kiBewertung = !kiBewertung">
        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                        {{ __('KI-Bewertung') }}
                    </span>
                    <flux:badge size="sm" color="blue">
                        {{ config("ai.providers.{$this->selectedResults->first()?->evaluation_provider}.models.{$this->selectedResults->first()?->evaluation_model}.label", '') }}
                    </flux:badge>
                </div>
                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="kiBewertung ? 'rotate-180' : ''" />
            </div>
        </td>
    </tr>

    {{-- Overall score row --}}
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ __('Gesamt') }}
        </td>
        @foreach($this->selectedResults as $result)
            <td wire:key="eval-overall-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                @if($result->evaluation_overall)
                    <div class="flex items-center justify-center gap-1">
                        @for($star = 1; $star <= 5; $star++)
                            <flux:icon.star
                                variant="solid"
                                @class([
                                    'size-4',
                                    'text-amber-400' => $result->evaluation_overall >= $star,
                                    'text-amber-400/50' => $result->evaluation_overall >= ($star - 0.5) && $result->evaluation_overall < $star,
                                    'text-zinc-300 dark:text-zinc-600' => $result->evaluation_overall < ($star - 0.5),
                                ])
                            />
                        @endfor
                        <span class="ml-1 text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($result->evaluation_overall, 1) }}</span>
                    </div>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>

    {{-- Individual criteria rows --}}
    @foreach($evaluationCriteria as $key => $label)
        <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                {{ $label }}
            </td>
            @foreach($this->selectedResults as $result)
                <td wire:key="eval-{{ $key }}-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                    @if($result->evaluation_scores && isset($result->evaluation_scores[$key]))
                        @php $score = $result->evaluation_scores[$key]; @endphp
                        <div class="flex items-center justify-center gap-2">
                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                                <div @class([
                                    'h-full rounded-full',
                                    'bg-red-500' => $score <= 2,
                                    'bg-amber-500' => $score === 3,
                                    'bg-green-500' => $score >= 4,
                                ]) style="width: {{ $score * 20 }}%"></div>
                            </div>
                            <span class="text-xs font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">{{ $score }}/5</span>
                        </div>
                    @else
                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach

    {{-- Summary row --}}
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ __('Fazit') }}
        </td>
        @foreach($this->selectedResults as $result)
            <td wire:key="eval-summary-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5">
                @if($result->evaluation_summary)
                    <p class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $result->evaluation_summary }}</p>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>
@endif
```

Update the `x-data` on the `<tbody>` (line 128) to include the new toggle:
```blade
<tbody x-data="{ metriken: true, qualitaet: false, kiBewertung: true }">
```

**Step 4: Show evaluation costs on the page**

After the Metriken/Qualitaet/Bewertung table, add a small costs summary if evaluation exists. Add below the comparison table closing `</div>` (around line 331):

```blade
@if($this->hasEvaluation)
    <div class="mt-2 flex items-center justify-end gap-2">
        <flux:text class="text-xs text-zinc-400">
            {{ __('Bewertungskosten') }}: ${{ number_format($this->totalEvaluationCost, 4) }}
        </flux:text>
    </div>
@endif
```

**Step 5: Run Pint**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 6: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php
git commit -m "feat: add KI-Bewertung UI section with evaluation button and scores"
```

---

### Task 6: Index Page — Evaluation costs in Gesamtkosten card

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php:121-128`
- Modify: `resources/views/livewire/benchmarks/index.blade.php:34-37`

**Context:**
- `totalCost` computed property is at line 121 in `Index.php`
- "Gesamtkosten" card is at line 34 in the blade

**Step 1: Add totalEvaluationCost computed property**

In `app/Livewire/Benchmarks/Index.php`, after `totalCost()` (line 128), add:

```php
#[Computed]
public function totalEvaluationCost(): float
{
    return (float) BenchmarkResult::query()
        ->whereNotNull('evaluation_cost')
        ->when($this->selectedRunId, fn ($query) => $query->where('benchmark_run_id', $this->selectedRunId))
        ->when(! $this->selectedRunId && $this->scenarioFilter, fn ($query) => $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
        ->sum('evaluation_cost');
}
```

**Step 2: Update the Gesamtkosten card in the blade**

Replace the Gesamtkosten card (lines 34-37) with:

```blade
<flux:card>
    <flux:text>{{ __('Gesamtkosten') }}</flux:text>
    <flux:heading size="xl" class="mt-2 tabular-nums">${{ number_format($this->totalCost, 2) }}</flux:heading>
    @if($this->totalEvaluationCost > 0)
        <flux:text class="mt-1 text-xs text-zinc-400">
            {{ __('davon Bewertung') }}: ${{ number_format($this->totalEvaluationCost, 4) }}
        </flux:text>
    @endif
</flux:card>
```

**Step 3: Run Pint**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 4: Commit**

```bash
git add app/Livewire/Benchmarks/Index.php resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: show evaluation costs in Gesamtkosten card on index page"
```

---

### Task 7: Run all tests and verify

**Step 1: Run the full test suite**

```bash
php.bat artisan test --compact
```

Expected: All tests pass.

**Step 2: Run Pint on all changed files**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 3: Final commit if needed**

```bash
git add -A
git commit -m "fix: formatting and test fixes"
```
