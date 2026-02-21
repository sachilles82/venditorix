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

it('searches benchmark runs by scenario name', function () {
    $matching = BenchmarkRun::factory()
        ->for(BenchmarkScenario::factory()->state(['name' => 'Autohaus Premium']), 'scenario')
        ->create();
    $other = BenchmarkRun::factory()
        ->for(BenchmarkScenario::factory()->state(['name' => 'Restaurant Standard']), 'scenario')
        ->create();

    Livewire::test(Index::class)
        ->set('search', 'Autohaus')
        ->assertViewHas('runs', fn ($runs) => $runs->contains($matching) && ! $runs->contains($other));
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

it('navigates to benchmark detail when clicking a run row', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSeeHtml(route('benchmarks.show', $run));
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
