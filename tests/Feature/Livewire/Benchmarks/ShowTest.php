<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Livewire\Benchmarks\Show;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the show page for own run', function () {
    $run = BenchmarkRun::factory()->create(['user_id' => $this->user->id]);

    $this->get(route('benchmarks.show', $run))->assertOk();
});

it('denies access to other users run', function () {
    $run = BenchmarkRun::factory()->create();

    $this->get(route('benchmarks.show', $run))->assertForbidden();
});

it('displays completed results with metrics', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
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
        'user_id' => $this->user->id,
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Läuft');
});

it('sorts results by quality_score desc then total_cost asc', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    $lowQuality = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 3.0,
        'total_cost' => 0.001,
    ]);
    $highQualityCheap = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
        'total_cost' => 0.002,
    ]);
    $highQualityExpensive = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
        'total_cost' => 0.050,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $results = $component->instance()->results();

    expect($results->pluck('id')->all())->toBe([
        $highQualityCheap->id,
        $highQualityExpensive->id,
        $lowQuality->id,
    ]);
});

it('computes best values per metric for highlighting', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
        'total_cost' => 0.010,
        'duration_ms' => 20000,
        'quality_score' => 4.0,
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'prompt_tokens' => 2000,
        'completion_tokens' => 1000,
        'total_cost' => 0.002,
        'duration_ms' => 10000,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $bestValues = $component->instance()->bestValues();

    expect($bestValues['tokens'])->toBe(1500)
        ->and($bestValues['cost'])->toBe('0.002000')
        ->and($bestValues['duration'])->toBe(10000)
        ->and($bestValues['quality'])->toBe('5.0');
});

it('allows user to rate a result', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 4);

    expect($result->fresh()->user_rating)->toBe('4.0');
});

it('rejects invalid rating values', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 6);

    expect($result->fresh()->user_rating)->toBeNull();
});

it('prevents rating results from other users runs', function () {
    $otherRun = BenchmarkRun::factory()->completed()->create();
    $otherResult = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $otherRun->id,
        'user_rating' => null,
    ]);

    $myRun = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $myRun])
        ->call('rateResult', $otherResult->id, 4);

    expect($otherResult->fresh()->user_rating)->toBeNull();
});

it('renders metrics comparison table with all completed results', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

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
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => 4.0,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('4.0');
});

it('renders accordion with generated blocks', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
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
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    expect($component->get('selectedModels'))->toContain($r1->id)
        ->and($component->get('selectedModels'))->toContain($r2->id);
});

it('filters selectedResults to only selected model IDs', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('selectedModels', [$r1->id]);

    $selectedResults = $component->instance()->selectedResults();

    expect($selectedResults)->toHaveCount(1)
        ->and($selectedResults->first()->id)->toBe($r1->id);
});

it('toggles a model on and off', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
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
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3);

    expect($result->fresh()->user_rating)->toBe('3.0');
});

it('rejects half-star ratings after simplification', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3.5);

    expect($result->fresh()->user_rating)->toBeNull();
});

it('hides deselected model from comparison', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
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

it('renders Wirklichkeit grouped examples side by side', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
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
