<?php

use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the benchmarks index page', function () {
    $this->get(route('benchmarks.index'))->assertOk();
});

it('displays recent benchmark runs', function () {
    $run = BenchmarkRun::factory()->create();

    Livewire::test(Index::class)
        ->assertSee($run->scenario->name);
});

it('filters benchmark runs by status', function () {
    $completed = BenchmarkRun::factory()->completed()->create();
    $pending = BenchmarkRun::factory()->create(); // default: pending

    Livewire::test(Index::class)
        ->set('statusFilter', 'completed')
        ->assertViewHas('runs', fn ($runs) => $runs->contains($completed) && ! $runs->contains($pending));
});

it('sorts benchmark runs by created_at ascending', function () {
    $old = BenchmarkRun::factory()->create(['created_at' => now()->subDays(2)]);
    $new = BenchmarkRun::factory()->create(['created_at' => now()]);

    Livewire::test(Index::class)
        ->call('sort', 'created_at') // default desc, first call toggles to asc
        ->assertSeeInOrder([$old->scenario->name, $new->scenario->name]);
});

it('paginates benchmark runs with configurable per page', function () {
    BenchmarkRun::factory()->count(15)->create();

    Livewire::test(Index::class)
        ->set('perPage', 10)
        ->assertViewHas('runs', fn ($runs) => $runs->count() === 10 && $runs->total() === 15);
});

it('renders the benchmark table with correct columns', function () {
    BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSee(__('Szenario'))
        ->assertSee(__('Modelle'))
        ->assertSee(__('Größen'))
        ->assertSee(__('Kosten'))
        ->assertSee(__('Status'))
        ->assertSee(__('Datum'));
});

it('renders scenario name as link to show page', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSeeHtml('href="'.route('benchmarks.show', $run).'"')
        ->assertSeeHtml('wire:navigate');
});

it('filters benchmark runs by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create(['name' => 'Szenario A']);
    $scenarioB = BenchmarkScenario::factory()->create(['name' => 'Szenario B']);
    $runA = BenchmarkRun::factory()->for($scenarioA, 'scenario')->create();
    $runB = BenchmarkRun::factory()->for($scenarioB, 'scenario')->create();

    Livewire::test(Index::class)
        ->set('scenarioFilter', $scenarioA->id)
        ->assertViewHas('runs', fn ($runs) => $runs->contains($runA) && ! $runs->contains($runB));
});

it('displays benchmark runs with total cost', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.015000]);
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.025000]);

    Livewire::test(Index::class)
        ->assertSee('$0.04');
});

it('shows $0.00 when run has no completed results', function () {
    BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSee('$0.00');
});

it('sorts by total cost ascending', function () {
    $cheapRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($cheapRun, 'run')->create(['total_cost' => 0.010000]);

    $expensiveRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($expensiveRun, 'run')->create(['total_cost' => 0.050000]);

    Livewire::test(Index::class)
        ->call('sort', 'results_sum_total_cost')
        ->assertSeeInOrder(['$0.01', '$0.05']);
});

it('sorts by total cost descending', function () {
    $cheapRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($cheapRun, 'run')->create(['total_cost' => 0.010000]);

    $expensiveRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($expensiveRun, 'run')->create(['total_cost' => 0.050000]);

    Livewire::test(Index::class)
        ->call('sort', 'results_sum_total_cost')
        ->call('sort', 'results_sum_total_cost')
        ->assertSeeInOrder(['$0.05', '$0.01']);
});

it('filters by scenario using string value from dropdown', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->for($scenario, 'scenario')->create();

    Livewire::test(Index::class)
        ->set('scenarioFilter', (string) $scenario->id)
        ->assertViewHas('runs', fn ($runs) => $runs->contains($run));
});

it('filters total cost by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create();
    $scenarioB = BenchmarkScenario::factory()->create();

    $runA = BenchmarkRun::factory()->completed()->for($scenarioA, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runA, 'run')->create(['total_cost' => 0.010000]);

    $runB = BenchmarkRun::factory()->completed()->for($scenarioB, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runB, 'run')->create(['total_cost' => 0.050000]);

    $component = Livewire::test(Index::class)
        ->set('scenarioFilter', (string) $scenarioA->id);

    expect($component->get('totalCost'))->toBe(0.01);
});

it('filters cost per model by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create();
    $scenarioB = BenchmarkScenario::factory()->create();

    $runA = BenchmarkRun::factory()->completed()->for($scenarioA, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runA, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
    ]);

    $runB = BenchmarkRun::factory()->completed()->for($scenarioB, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runB, 'run')->create([
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-4o',
        'total_cost' => 0.020000,
    ]);

    $component = Livewire::test(Index::class)
        ->set('scenarioFilter', (string) $scenarioA->id);

    $costPerModel = $component->get('costPerModel');
    expect($costPerModel)->toHaveCount(1);
    expect($costPerModel[0]['cost'])->toBe(0.01);
});

it('displays columns in correct order', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.010000]);

    Livewire::test(Index::class)
        ->assertSeeInOrder([
            __('Szenario'),
            __('Modelle'),
            __('Größen'),
            __('Kosten'),
            __('Status'),
            __('Datum'),
        ]);
});

it('shows cost for a specific run when clicking chart button', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.030000,
    ]);
    BenchmarkResult::factory()->completed()->for($run, 'run')->create([
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-4o',
        'total_cost' => 0.020000,
    ]);

    $component = Livewire::test(Index::class)
        ->call('showRunCost', $run->id);

    expect($component->get('selectedRunId'))->toBe($run->id);
    expect($component->get('totalCost'))->toBe(0.05);
    expect($component->get('selectedRunLabel'))->toContain($run->scenario->name);

    $costPerModel = $component->get('costPerModel');
    expect($costPerModel)->toHaveCount(2);
});

it('clears run cost filter and resets to average', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
    ]);

    $component = Livewire::test(Index::class)
        ->call('showRunCost', $run->id);

    expect($component->get('selectedRunId'))->toBe($run->id);

    $component->call('clearRunCost');

    expect($component->get('selectedRunId'))->toBe(0);
    expect($component->get('selectedRunLabel'))->toBe('');
    expect($component->get('costChartHeading'))->toBe(__('Kosten pro Modell (Ø)'));
});

it('shows selected run badge above table', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.010000]);

    Livewire::test(Index::class)
        ->assertDontSee($run->scenario->name.' — '.$run->created_at->format('d.m.Y H:i'))
        ->call('showRunCost', $run->id)
        ->assertSee($run->scenario->name.' — '.$run->created_at->format('d.m.Y H:i'))
        ->call('clearRunCost')
        ->assertDontSee($run->scenario->name.' — '.$run->created_at->format('d.m.Y H:i'));
});

it('resets selected run when scenario filter changes', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->completed()->for($scenario, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.010000]);

    $component = Livewire::test(Index::class)
        ->call('showRunCost', $run->id);

    expect($component->get('selectedRunId'))->toBe($run->id);

    $component->set('scenarioFilter', (string) $scenario->id);

    expect($component->get('selectedRunId'))->toBe(0);
});

it('ignores invalid sort columns', function () {
    BenchmarkRun::factory()->create();

    Livewire::test(Index::class)
        ->call('sort', 'invalid_column')
        ->assertSet('sortBy', 'created_at')
        ->assertSet('sortDirection', 'desc');
});

it('resets perPage to 10 for invalid values', function () {
    BenchmarkRun::factory()->count(5)->create();

    Livewire::test(Index::class)
        ->set('perPage', 999)
        ->assertSet('perPage', 10);
});

it('groups cost per model by provider and model for single run with multiple sizes', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
        'example_size' => 'kurz',
    ]);
    BenchmarkResult::factory()->completed()->for($run, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.020000,
        'example_size' => 'lang',
    ]);

    $component = Livewire::test(Index::class)
        ->call('showRunCost', $run->id);

    $costPerModel = $component->get('costPerModel');

    // Should have one grouped entry, not two duplicate bars
    expect($costPerModel)->toHaveCount(1);
    expect($costPerModel[0]['cost'])->toBe(0.03); // SUM(0.01 + 0.02)
});
