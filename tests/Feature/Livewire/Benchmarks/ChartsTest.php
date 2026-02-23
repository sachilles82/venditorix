<?php

use App\Livewire\Benchmarks\Charts;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the charts component', function () {
    Livewire::test(Charts::class)->assertOk();
});

it('shows empty state when no completed results exist', function () {
    Livewire::test(Charts::class)
        ->assertSee('Noch keine Ergebnisse');
});

it('lists available runs in the dropdown', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Charts::class)
        ->assertSee($run->scenario->name);
});

it('aggregates data across all runs by default', function () {
    $run1 = BenchmarkRun::factory()->completed()->create();
    $run2 = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run1->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
        'duration_ms' => 2000,
        'quality_score' => 4.0,
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run2->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.020000,
        'duration_ms' => 4000,
        'quality_score' => 2.0,
        'prompt_tokens' => 2000,
        'completion_tokens' => 1000,
    ]);

    $component = Livewire::test(Charts::class);

    $chartData = $component->get('chartData');

    // Should have one entry for anthropic:claude-sonnet-4-6
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['model'])->toBe('Claude Sonnet 4.6');
    expect((float) $chartData[0]['cost'])->toBe(0.015); // AVG(0.01, 0.02)
    expect($chartData[0]['duration'])->toBe(3.0); // AVG(2000, 4000) in seconds
    expect((float) $chartData[0]['quality'])->toBe(3.0); // AVG(4.0, 2.0)
    expect($chartData[0]['prompt_tokens'])->toBe(1500); // AVG(1000, 2000)
    expect($chartData[0]['completion_tokens'])->toBe(750); // AVG(500, 1000)
});

it('filters data to a specific run when selected', function () {
    $run1 = BenchmarkRun::factory()->completed()->create();
    $run2 = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run1->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run2->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-opus-4-6',
        'total_cost' => 0.020000,
    ]);

    $component = Livewire::test(Charts::class)
        ->set('selectedRunId', (string) $run1->id);

    $chartData = $component->get('chartData');

    // Should only have the result from run1
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['model'])->toBe('Claude Sonnet 4.6');
});

it('filters chart data by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create();
    $scenarioB = BenchmarkScenario::factory()->create();

    $runA = BenchmarkRun::factory()->completed()->for($scenarioA, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runA, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.01,
    ]);

    $runB = BenchmarkRun::factory()->completed()->for($scenarioB, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runB, 'run')->create([
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-4o',
        'total_cost' => 0.02,
    ]);

    $component = Livewire::test(Charts::class, ['scenarioFilter' => (string) $scenarioA->id]);

    $chartData = $component->get('chartData');
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['provider'])->toBe('anthropic');
});

it('computes overview data with normalized values', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
        'duration_ms' => 2000,
        'quality_score' => 5.0,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'deepseek-chat',
        'ai_provider' => 'deepseek',
        'total_cost' => 0.020000,
        'duration_ms' => 4000,
        'quality_score' => 2.5,
    ]);

    $component = Livewire::test(Charts::class);

    $overviewData = $component->get('overviewData');

    expect($overviewData)->toHaveCount(2);

    // Quality: 5.0 is max -> 100%, 2.5 -> 50%
    // Cost: inverted, 0.01 is best -> 100%, 0.02 -> 50%
    // Duration: inverted, 2000 is best -> 100%, 4000 -> 50%
    $sonnet = collect($overviewData)->firstWhere('model', 'Claude Sonnet 4.6');
    $deepseek = collect($overviewData)->firstWhere('model', 'DeepSeek Chat');

    expect($sonnet['quality_pct'])->toBe(100.0);
    expect($sonnet['cost_pct'])->toBe(100.0);
    expect($sonnet['speed_pct'])->toBe(100.0);
    expect($deepseek['quality_pct'])->toBe(50.0);
    expect($deepseek['cost_pct'])->toBe(50.0);
    expect($deepseek['speed_pct'])->toBe(50.0);
});

it('gives 100% cost and speed score to zero-cost and zero-duration models', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.0,
        'duration_ms' => 0,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Charts::class);
    $overviewData = $component->get('overviewData');

    expect($overviewData)->toHaveCount(1);
    expect($overviewData[0]['cost_pct'])->toBe(100.0);
    expect($overviewData[0]['speed_pct'])->toBe(100.0);
});

it('filters available runs by scenarioFilter on mount', function () {
    $scenarioA = BenchmarkScenario::factory()->create();
    $scenarioB = BenchmarkScenario::factory()->create();

    $runA = BenchmarkRun::factory()->completed()->for($scenarioA, 'scenario')->create();
    $runB = BenchmarkRun::factory()->completed()->for($scenarioB, 'scenario')->create();

    $component = Livewire::test(Charts::class, ['scenarioFilter' => (string) $scenarioA->id]);

    $availableRuns = $component->instance()->availableRuns();

    expect($availableRuns)->toHaveCount(1);
    expect($availableRuns->first()->id)->toBe($runA->id);
});
