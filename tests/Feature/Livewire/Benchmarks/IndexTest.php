<?php

use App\Livewire\Benchmarks\Index;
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

it('embeds the benchmark charts component', function () {
    Livewire::test(Index::class)
        ->assertSeeLivewire(\App\Livewire\Benchmarks\Charts::class);
});

it('filters benchmark runs by status', function () {
    $completed = BenchmarkRun::factory()->completed()->create();
    $pending = BenchmarkRun::factory()->create(); // default: pending

    Livewire::test(Index::class)
        ->set('statusFilter', 'completed')
        ->assertSee($completed->scenario->name)
        ->assertDontSee($pending->scenario->name);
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
        ->assertSee('Autohaus Premium')
        ->assertDontSee('Restaurant Standard');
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

it('filters benchmark runs by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create(['name' => 'Szenario A']);
    $scenarioB = BenchmarkScenario::factory()->create(['name' => 'Szenario B']);
    $runA = BenchmarkRun::factory()->for($scenarioA, 'scenario')->create();
    $runB = BenchmarkRun::factory()->for($scenarioB, 'scenario')->create();

    Livewire::test(Index::class)
        ->set('scenarioFilter', $scenarioA->id)
        ->assertSee('Szenario A')
        ->assertDontSee('Szenario B');
});
