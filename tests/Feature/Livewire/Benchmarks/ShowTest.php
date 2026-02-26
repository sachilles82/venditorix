<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Enums\ExampleSize;
use App\Jobs\RunBenchmarkModel;
use App\Livewire\Benchmarks\Show;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the show page', function () {
    $run = BenchmarkRun::factory()->create();

    $this->get(route('benchmarks.show', $run))->assertOk();
});

it('displays completed results with metrics', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1500,
        'completion_tokens' => 800,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('2.300')
        ->assertSee('Abgeschlossen');
});

it('polls while run is in progress', function () {
    $run = BenchmarkRun::factory()->create([
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Läuft');
});

it('sorts results by quality_score desc', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    $lowQuality = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 3.0,
    ]);
    $highQuality = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $results = $component->instance()->results();

    expect($results->first()->id)->toBe($highQuality->id)
        ->and($results->last()->id)->toBe($lowQuality->id);
});

it('computes best values per metric using stored total_cost', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'total_cost' => 0.005,
        'duration_ms' => 20000,
        'quality_score' => 4.0,
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'total_cost' => 0.010,
        'duration_ms' => 10000,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $bestValues = $component->instance()->bestValues();

    expect($bestValues['tokens'])->toBeInt()
        ->and($bestValues['cost'])->toBe(0.005)
        ->and($bestValues['duration'])->toBe(10000)
        ->and($bestValues['quality'])->toBe('5.0');
});

it('allows user to rate a result', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 4);

    expect($result->fresh()->user_rating)->toBe('4.0');
});

it('rejects invalid rating values', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 6);

    expect($result->fresh()->user_rating)->toBeNull();
});

it('prevents rating results from other runs', function () {
    $otherRun = BenchmarkRun::factory()->completed()->create();
    $otherResult = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $otherRun->id,
        'user_rating' => null,
    ]);

    $myRun = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Show::class, ['benchmarkRun' => $myRun])
        ->call('rateResult', $otherResult->id, 4);

    expect($otherResult->fresh()->user_rating)->toBeNull();
});

it('renders metrics comparison table with all completed results', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 8000,
        'completion_tokens' => 2000,
        'total_cost' => 0.05,
        'duration_ms' => 30000,
        'quality_score' => 4.0,
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 6000,
        'completion_tokens' => 1000,
        'total_cost' => 0.002,
        'duration_ms' => 20000,
        'quality_score' => 5.0,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Tokens')
        ->assertSee('Kosten')
        ->assertSee('Dauer')
        ->assertSee('Meine Wertung');
});

it('displays star rating for rated results', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => 4.0,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('4.0');
});

it('renders accordion with generated blocks', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Unique block A content here'],
            ['block_type' => 'B', 'label' => 'Bruecke', 'content' => 'Unique block B content here'],
        ],
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Unique block A content here')
        ->assertSee('Unique block B content here');
});

it('initializes selectedModels with all result IDs on mount', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    expect($component->get('selectedModels'))->toContain($r1->id)
        ->and($component->get('selectedModels'))->toContain($r2->id);
});

it('filters selectedResults to only selected model IDs', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('selectedModels', [$r1->id]);

    $selectedResults = $component->instance()->selectedResults();

    expect($selectedResults)->toHaveCount(1)
        ->and($selectedResults->first()->id)->toBe($r1->id);
});

it('toggles a model on and off', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    // Both selected initially
    expect($component->get('selectedModels'))->toContain($r1->id)->toContain($r2->id);

    // Deselect r1
    $component->call('toggleModel', $r1->id);
    expect($component->get('selectedModels'))->not->toContain($r1->id)
        ->and($component->get('selectedModels'))->toContain($r2->id);

    // Re-select r1
    $component->call('toggleModel', $r1->id);
    expect($component->get('selectedModels'))->toContain($r1->id);
});

it('accepts whole-star ratings 1 through 5', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3);

    expect($result->fresh()->user_rating)->toBe('3.0');
});

it('rejects half-star ratings after simplification', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3.5);

    expect($result->fresh()->user_rating)->toBeNull();
});

it('hides deselected model from comparison', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $r1 = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 5000,
        'completion_tokens' => 1000,
    ]);
    $r2 = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 3000,
        'completion_tokens' => 500,
    ]);

    // Deselect r1 — its token count (6.000) should disappear, r2's (3.500) stays
    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('selectedModels', [$r2->id])
        ->assertSee('3.500')
        ->assertDontSee('6.000');
});

it('sorts selectedResults by cost ascending when sortBy is cost', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $expensive = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'total_cost' => 0.050000,
        'quality_score' => 5.0,
    ]);
    $cheap = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'total_cost' => 0.002000,
        'quality_score' => 3.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('sortBy', 'cost');

    $sorted = $component->instance()->selectedResults();

    expect($sorted->first()->id)->toBe($cheap->id)
        ->and($sorted->last()->id)->toBe($expensive->id);
});

it('sorts selectedResults by duration ascending when sortBy is speed', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $slow = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'duration_ms' => 30000,
        'quality_score' => 5.0,
    ]);
    $fast = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'duration_ms' => 5000,
        'quality_score' => 3.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('sortBy', 'speed');

    $sorted = $component->instance()->selectedResults();

    expect($sorted->first()->id)->toBe($fast->id)
        ->and($sorted->last()->id)->toBe($slow->id);
});

it('defaults sortBy to quality and sorts by quality_score descending', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $low = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 2.0,
    ]);
    $high = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    expect($component->get('sortBy'))->toBe('quality');

    $sorted = $component->instance()->selectedResults();

    expect($sorted->first()->id)->toBe($high->id)
        ->and($sorted->last()->id)->toBe($low->id);
});

it('renders Wirklichkeit grouped examples side by side', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 1', 'content' => 'W1 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 1', 'content' => 'W1 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 1', 'content' => 'W1 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 1', 'content' => 'W1 block D unique'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 2', 'content' => 'W2 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 2', 'content' => 'W2 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 2', 'content' => 'W2 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 2', 'content' => 'W2 block D unique'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 3', 'content' => 'W3 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 3', 'content' => 'W3 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 3', 'content' => 'W3 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 3', 'content' => 'W3 block D unique'],
        ],
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Wirklichkeit 1')
        ->assertSee('Wirklichkeit 2')
        ->assertSee('Wirklichkeit 3')
        ->assertSee('W1 block A unique')
        ->assertSee('W2 block A unique')
        ->assertSee('W3 block A unique');
});

it('initializes selectedSize from run selected_sizes', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id, 'example_size' => ExampleSize::Kurz]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id, 'example_size' => ExampleSize::Lang]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', 'kurz');
});

it('filters results by selectedSize', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Kurz,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Lang,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    // selectedSize is 'kurz' (first in selected_sizes), so only 1 result shown
    expect($component->get('selectedModels'))->toHaveCount(1);
});

it('resets selectedModels when selectedSize changes', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Kurz,
    ]);
    $langResult = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Lang,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', 'kurz')
        ->set('selectedSize', 'lang')
        ->assertSet('selectedModels', [$langResult->id]);
});

it('shows all results when selectedSize is null (old runs)', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
        'selected_sizes' => null,
    ]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    expect($component->get('selectedSize'))->toBeNull()
        ->and($component->get('selectedModels'))->toHaveCount(2);
});

it('shows 0,0s for pending results instead of skeleton', function () {
    $run = BenchmarkRun::factory()->create([
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Pending,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('0,0s');
});

it('dispatches RunBenchmarkModel jobs for each pending result on startRun', function () {
    Queue::fake();

    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
        'status' => BenchmarkRunStatus::Pending,
    ]);
    BenchmarkResult::factory()->count(3)->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Pending,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('startRun');

    Queue::assertCount(3);
    Queue::assertPushed(RunBenchmarkModel::class, 3);
    Queue::assertPushedOn('benchmark', RunBenchmarkModel::class);

    expect($run->fresh()->status)->toBe(BenchmarkRunStatus::Running);
});

it('does not dispatch jobs when no pending results exist', function () {
    Queue::fake();

    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('startRun');

    Queue::assertNothingPushed();
});

it('renders live counter for running results with started_at', function () {
    $run = BenchmarkRun::factory()->create([
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
        'started_at' => now()->subSeconds(5),
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSeeHtml('x-data=')
        ->assertSee('Läuft');
});

it('copies result text for active evaluation tab to clipboard', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'formality' => 'sie',
        'customer_mood' => 'skeptisch',
        'sales_tone' => 'balanced',
        'speech_type' => 'verkaufsleitfaden-pos',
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
            'gedankenlesen_effekt' => 4,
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
                ->toContain('Skeptisch');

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

it('copies result text with all evaluations when allEvaluations is true', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => array_map(fn ($i) => [
            'block_type' => ['A', 'B', 'C', 'D'][$i % 4],
            'label' => 'Label '.$i,
            'content' => 'Content '.$i,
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
        ->assertSeeHtml('wire:click="copyResultText('.$result->id.', false)"');
});

it('displays empathy alignment score when present in evaluation', function () {
    $map = \App\Models\EmpathyMap::factory()->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => [
            'fears' => ['Kontrollverlust'],
            'longings' => ['Souveraenitaet'],
            'mirrorTokens' => ['Token1', 'Token2'],
            'throughline' => 'Fear -> Doubt -> Longing',
            'doubts' => [],
            'sceneAnchors' => [],
            'decisionCriteria' => [],
            'sourceMeta' => [],
        ],
    ]);
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
    ]);
    $result->evaluations()->create([
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
        'scores' => [
            'gedankenlesen_effekt' => 4,
            'belief_stimmigkeit' => 4,
            'natuerlichkeit' => 4,
            'zielgruppen_passung' => 4,
            'dramaturgie' => 4,
            'formeltreue' => 4,
            'empathy_alignment' => 5,
            'mirror_tokens_found' => ['Token1'],
        ],
        'summary' => 'Excellent',
        'overall' => 4.5,
        'cost' => 0.01,
        'tokens' => 100,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Empathy-Verankerung');
});

it('shows kernel info in show page header when scenario has kernel', function () {
    $map = \App\Models\EmpathyMap::factory()->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => [
            'fears' => ['Kontrollverlust'],
            'longings' => ['Souveraenitaet'],
            'mirrorTokens' => ['Token1', 'Token2'],
            'throughline' => 'Fear -> Doubt -> Longing',
            'doubts' => [],
            'sceneAnchors' => [],
            'decisionCriteria' => [],
            'sourceMeta' => [],
        ],
    ]);
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Empathy Kernel:')
        ->assertSee('1 Fears')
        ->assertSee('1 Longings')
        ->assertSee('2 Tokens');
});
